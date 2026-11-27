<?php

namespace App\Services\Generations;

use App\Billing\PixelforgePricing;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use App\Services\Credits\CreditService;
use App\Services\Credits\InsufficientCreditsException;
use App\Services\Pixelforge\PixelforgeClient;
use App\Services\Pixelforge\PixelforgeException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerationService
{
    public function __construct(
        private readonly PixelforgePricing $pricing,
        private readonly PixelforgeClient $client,
        private readonly CreditService $credits,
    ) {}

    /**
     * @param  array{prompt: string, size: string, quality: string, reference_images?: list<string>}  $input
     *
     * @throws InsufficientCreditsException
     * @throws PixelforgeException
     */
    public function create(User $user, array $input): Generation
    {
        $referenceImages = array_values(array_filter($input['reference_images'] ?? []));
        $estimate = $this->pricing->estimate(
            $input['prompt'],
            $input['size'],
            $input['quality'],
            $referenceImages,
        );

        $generation = DB::transaction(function () use ($user, $input, $referenceImages, $estimate) {
            $generation = Generation::create([
                'user_id' => $user->id,
                'idempotency_key' => (string) Str::uuid(),
                'prompt' => $input['prompt'],
                'size' => $input['size'],
                'quality' => $input['quality'],
                'reference_images' => $referenceImages,
                'status' => GenerationStatus::PendingSubmit,
                'estimated_cost' => $estimate['user_cost'],
                'rates' => $estimate['rates'],
            ]);

            $this->credits->holdForGeneration($user, $generation, $estimate['user_cost']);

            return $generation->fresh();
        });

        try {
            $payload = [
                'prompt' => $generation->prompt,
                'size' => $generation->size,
                'quality' => $generation->quality,
                'metadata' => [
                    'app_generation_id' => (string) $generation->id,
                    'user_id' => (string) $user->id,
                ],
            ];

            if ($referenceImages !== []) {
                $payload['reference_images'] = $referenceImages;
            }

            $remote = $this->client->createGeneration($payload, $generation->idempotency_key);

            $generation->pixelforge_id = $remote['id'];
            $generation->status = GenerationStatus::from($remote['status'] ?? 'queued');
            $generation->rates = $remote['rates'] ?? $generation->rates;
            $generation->save();

            return $generation->fresh();
        } catch (PixelforgeException $e) {
            $generation->status = GenerationStatus::Failed;
            $generation->error_code = $e->code;
            $generation->error_message = $e->userMessage();
            $generation->completed_at = now();
            $generation->save();

            $this->credits->refundHold($generation, 'Pixelforge rejected the request');

            throw $e;
        }
    }

    /**
     * Apply a Pixelforge generation payload, respecting monotonic status.
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyRemotePayload(array $payload): ?Generation
    {
        $pixelforgeId = $payload['id'] ?? null;
        if (! is_string($pixelforgeId) || $pixelforgeId === '') {
            return null;
        }

        $generation = Generation::query()
            ->where('pixelforge_id', $pixelforgeId)
            ->first();

        if (! $generation && isset($payload['metadata']['app_generation_id'])) {
            $generation = Generation::query()->find($payload['metadata']['app_generation_id']);
            if ($generation && ! $generation->pixelforge_id) {
                $generation->pixelforge_id = $pixelforgeId;
                $generation->save();
            }
        }

        if (! $generation) {
            return null;
        }

        return DB::transaction(function () use ($generation, $payload) {
            $generation = Generation::query()->whereKey($generation->id)->lockForUpdate()->firstOrFail();

            $nextStatus = GenerationStatus::tryFrom((string) ($payload['status'] ?? ''));
            if (! $nextStatus) {
                return $generation;
            }

            if (! $generation->status->canTransitionTo($nextStatus) && $generation->status !== $nextStatus) {
                return $generation;
            }

            if ($generation->status->isTerminal() && $generation->status !== $nextStatus) {
                return $generation;
            }

            $generation->status = $nextStatus;
            $generation->image_url = $payload['image_url'] ?? $generation->image_url;
            $generation->image_url_expires_at = isset($payload['image_url_expires_at'])
                ? $payload['image_url_expires_at']
                : $generation->image_url_expires_at;
            $generation->started_at = isset($payload['started_at']) ? $payload['started_at'] : $generation->started_at;
            $generation->completed_at = isset($payload['completed_at']) ? $payload['completed_at'] : $generation->completed_at;
            $generation->rates = $payload['rates'] ?? $generation->rates;

            if ($nextStatus === GenerationStatus::Failed) {
                $generation->error_code = $payload['error']['code'] ?? 'generation_failed';
                $generation->error_message = $payload['error']['message'] ?? 'Generation failed.';
                $generation->save();
                $this->credits->refundHold($generation, 'Generation failed — no charge');

                return $generation->fresh();
            }

            if ($nextStatus === GenerationStatus::Succeeded) {
                $usage = $payload['usage'] ?? null;
                $rates = $payload['rates'] ?? $generation->rates;

                if (is_array($usage) && is_array($rates)) {
                    $costs = $this->pricing->actualCost($usage, $rates);
                    $generation->usage = $usage;
                    $generation->provider_cost = $costs['provider_cost'];
                    $generation->save();
                    $this->credits->settleSucceeded($generation, $costs['user_cost']);
                } else {
                    $generation->save();
                }

                return $generation->fresh();
            }

            $generation->save();

            return $generation->fresh();
        });
    }

    public function refreshFromProvider(Generation $generation): ?Generation
    {
        if (! $generation->pixelforge_id) {
            return $generation;
        }

        try {
            $remote = $this->client->getGeneration($generation->pixelforge_id);

            return $this->applyRemotePayload($remote);
        } catch (PixelforgeException) {
            return $generation;
        }
    }
}
