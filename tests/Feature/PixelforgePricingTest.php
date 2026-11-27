<?php

use App\Billing\PixelforgePricing;
use Illuminate\Support\Facades\Http;

it('estimates worst-case user cost with markup', function () {
    Http::fake([
        '*/pricing' => Http::response([
            'object' => 'pricing',
            'currency' => 'usd',
            'unit' => 'per_1m_tokens',
            'rates' => [
                'input_text_tokens' => '5.00',
                'input_image_tokens' => '10.00',
                'output_tokens' => '40.00',
                'reasoning_tokens' => '12.50',
            ],
            'tokens' => [
                'characters_per_text_token' => 4,
                'text_token_variance' => 0.15,
                'per_reference_image' => 765,
                'output' => [
                    'high' => [
                        '1536x1024' => 6450,
                    ],
                ],
                'reasoning' => [
                    'high' => ['min' => 1000, 'max' => 8000],
                ],
            ],
        ]),
    ]);

    $pricing = new PixelforgePricing;
    $prompt = str_repeat('a', 400);
    $estimate = $pricing->estimate($prompt, '1536x1024', 'high', [
        'https://example.com/a.png',
        'https://example.com/b.png',
    ]);

    // Matches docs worked example max provider cost 0.373875000
    expect($estimate['provider_cost'])->toBe(373_875_000);
    expect($estimate['user_cost'])->toBe((int) floor(373_875_000 * 5 / 4));
});

it('computes actual cost from usage and rates', function () {
    Http::fake();

    $pricing = new PixelforgePricing;
    $actual = $pricing->actualCost([
        'input_text_tokens' => 12,
        'input_image_tokens' => 765,
        'output_tokens' => 6450,
        'reasoning_tokens' => 3184,
    ], [
        'input_text_tokens' => '5.00',
        'input_image_tokens' => '10.00',
        'output_tokens' => '40.00',
        'reasoning_tokens' => '12.50',
    ]);

    expect($actual['provider_cost'])->toBe(
        (12 * 5_000_000_000) / 1_000_000
        + (765 * 10_000_000_000) / 1_000_000
        + (6450 * 40_000_000_000) / 1_000_000
        + (3184 * 12_500_000_000) / 1_000_000
    );
});
