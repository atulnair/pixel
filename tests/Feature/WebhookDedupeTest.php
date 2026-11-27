<?php

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Support\Money;
use Illuminate\Support\Str;

function signPixelforgePayload(string $payload, string $secret, ?int $timestamp = null): string
{
    $timestamp ??= time();
    $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    return "t={$timestamp},v1={$sig}";
}

it('accepts a signed webhook and ignores duplicates', function () {
    config([
        'services.pixelforge.webhook_secret' => 'whsec_test_secret',
        'services.pixelforge.webhook_tolerance_seconds' => 300,
    ]);

    $user = User::factory()->create([
        'credit_balance' => Money::dollarsToNanodollars(10),
        'email_verified_at' => now(),
    ]);

    $generation = Generation::create([
        'user_id' => $user->id,
        'pixelforge_id' => 'gen_test_webhook_1',
        'idempotency_key' => (string) Str::uuid(),
        'prompt' => 'test [succeed]',
        'size' => '1024x1024',
        'quality' => 'low',
        'status' => GenerationStatus::Queued,
        'estimated_cost' => 1_000_000,
        'held_amount' => 1_000_000,
        'rates' => [
            'input_text_tokens' => '5.00',
            'input_image_tokens' => '10.00',
            'output_tokens' => '40.00',
            'reasoning_tokens' => '12.50',
        ],
    ]);

    $payload = json_encode([
        'id' => 'evt_test_duplicate_1',
        'object' => 'event',
        'type' => 'generation.succeeded',
        'created_at' => now()->toIso8601String(),
        'data' => [
            'object' => [
                'id' => 'gen_test_webhook_1',
                'object' => 'generation',
                'status' => 'succeeded',
                'prompt' => 'test [succeed]',
                'size' => '1024x1024',
                'quality' => 'low',
                'reference_images' => [],
                'metadata' => ['app_generation_id' => (string) $generation->id],
                'image_url' => 'https://example.com/image.png',
                'image_url_expires_at' => now()->addDay()->toIso8601String(),
                'usage' => [
                    'input_text_tokens' => 4,
                    'input_image_tokens' => 0,
                    'output_tokens' => 280,
                    'reasoning_tokens' => 10,
                    'total_tokens' => 294,
                ],
                'rates' => [
                    'input_text_tokens' => '5.00',
                    'input_image_tokens' => '10.00',
                    'output_tokens' => '40.00',
                    'reasoning_tokens' => '12.50',
                ],
                'error' => null,
                'created_at' => now()->toIso8601String(),
                'started_at' => now()->toIso8601String(),
                'completed_at' => now()->toIso8601String(),
            ],
        ],
    ], JSON_THROW_ON_ERROR);

    $signature = signPixelforgePayload($payload, 'whsec_test_secret');

    $this->call(
        'POST',
        '/webhooks/pixelforge',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Pixelforge-Signature' => $signature,
        ],
        $payload,
    )->assertNoContent();

    expect(WebhookEvent::query()->where('event_id', 'evt_test_duplicate_1')->count())->toBe(1);
    expect($generation->fresh()->status)->toBe(GenerationStatus::Succeeded);
    expect($generation->fresh()->actual_cost)->not->toBeNull();

    // Duplicate delivery
    $this->call(
        'POST',
        '/webhooks/pixelforge',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Pixelforge-Signature' => $signature,
        ],
        $payload,
    )->assertNoContent();

    expect(WebhookEvent::query()->where('event_id', 'evt_test_duplicate_1')->count())->toBe(1);
});

it('rejects invalid signatures', function () {
    config([
        'services.pixelforge.webhook_secret' => 'whsec_test_secret',
    ]);

    $payload = json_encode(['id' => 'evt_bad', 'type' => 'ping', 'data' => ['object' => []]], JSON_THROW_ON_ERROR);

    $this->call(
        'POST',
        '/webhooks/pixelforge',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_Pixelforge-Signature' => 't='.time().',v1=deadbeef',
        ],
        $payload,
    )->assertStatus(400);
});
