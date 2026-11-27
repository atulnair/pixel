<?php

namespace App\Http\Controllers;

use App\Models\WebhookEvent;
use App\Services\Generations\GenerationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class PixelforgeWebhookController extends Controller
{
    public function __invoke(Request $request, GenerationService $generations): Response
    {
        $payload = $request->getContent();
        $signatureHeader = (string) $request->header('Pixelforge-Signature', '');

        $signature = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $signature[$key] = $value;
        }

        $timestamp = (int) ($signature['t'] ?? 0);
        $secret = (string) config('services.pixelforge.webhook_secret');
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
        $tolerance = (int) config('services.pixelforge.webhook_tolerance_seconds', 300);

        if ($secret === ''
            || ! hash_equals($expected, $signature['v1'] ?? '')
            || abs(time() - $timestamp) > $tolerance
        ) {
            abort(400, 'Invalid Pixelforge signature.');
        }

        $event = json_decode($payload, true);
        if (! is_array($event) || empty($event['id'])) {
            abort(400, 'Invalid event payload.');
        }

        try {
            WebhookEvent::create([
                'event_id' => $event['id'],
                'type' => (string) ($event['type'] ?? 'unknown'),
                'pixelforge_generation_id' => $event['data']['object']['id'] ?? null,
                'processed_at' => now(),
            ]);
        } catch (QueryException $e) {
            // Duplicate event id — already processed.
            return response()->noContent();
        }

        if (($event['type'] ?? null) === 'ping') {
            return response()->noContent();
        }

        $object = $event['data']['object'] ?? null;
        if (is_array($object)) {
            try {
                $generations->applyRemotePayload($object);
            } catch (\Throwable $e) {
                Log::error('Failed to apply Pixelforge webhook', [
                    'event_id' => $event['id'],
                    'error' => $e->getMessage(),
                ]);
                // Still return 204 so Pixelforge does not retry forever for app bugs;
                // we have the event recorded and can reconcile via poll.
            }
        }

        return response()->noContent();
    }
}
