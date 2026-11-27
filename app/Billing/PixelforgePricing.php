<?php

namespace App\Billing;

use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PixelforgePricing
{
    public function pricing(): array
    {
        return Cache::remember('pixelforge.pricing', now()->addHour(), function () {
            $response = Http::timeout(15)
                ->get(rtrim(config('services.pixelforge.base_url'), '/').'/pricing')
                ->throw()
                ->json();

            return $response;
        });
    }

    public function rates(): array
    {
        return $this->pricing()['rates'];
    }

    /**
     * Worst-case user-facing estimate (provider max × 1.25) in nanodollars.
     *
     * @param  list<string>  $referenceImages
     * @return array{provider_cost: int, user_cost: int, breakdown: array<string, int>}
     */
    public function estimate(string $prompt, string $size, string $quality, array $referenceImages = []): array
    {
        $pricing = $this->pricing();
        $rates = $pricing['rates'];
        $tokens = $pricing['tokens'];

        $chars = mb_strlen($prompt);
        $estimatedTextTokens = (int) ceil($chars / max(1, (int) $tokens['characters_per_text_token']));
        $variance = (float) $tokens['text_token_variance'];
        $maxTextTokens = (int) ceil($estimatedTextTokens * (1 + $variance));

        $imageTokens = count($referenceImages) * (int) $tokens['per_reference_image'];
        $outputTokens = (int) ($tokens['output'][$quality][$size] ?? 0);
        $maxReasoningTokens = (int) ($tokens['reasoning'][$quality]['max'] ?? 0);

        $breakdown = [
            'input_text_tokens' => Money::tokenCostNanodollars($maxTextTokens, $rates['input_text_tokens']),
            'input_image_tokens' => Money::tokenCostNanodollars($imageTokens, $rates['input_image_tokens']),
            'output_tokens' => Money::tokenCostNanodollars($outputTokens, $rates['output_tokens']),
            'reasoning_tokens' => Money::tokenCostNanodollars($maxReasoningTokens, $rates['reasoning_tokens']),
        ];

        $providerCost = array_sum($breakdown);

        return [
            'provider_cost' => $providerCost,
            'user_cost' => Money::withMarkup($providerCost),
            'breakdown' => $breakdown,
            'token_estimates' => [
                'input_text_tokens' => $maxTextTokens,
                'input_image_tokens' => $imageTokens,
                'output_tokens' => $outputTokens,
                'reasoning_tokens' => $maxReasoningTokens,
            ],
            'rates' => $rates,
        ];
    }

    /**
     * Exact provider cost from completed usage + frozen rates.
     *
     * @param  array{input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int}  $usage
     * @param  array{input_text_tokens: string, input_image_tokens: string, output_tokens: string, reasoning_tokens: string}  $rates
     * @return array{provider_cost: int, user_cost: int}
     */
    public function actualCost(array $usage, array $rates): array
    {
        $providerCost =
            Money::tokenCostNanodollars((int) $usage['input_text_tokens'], $rates['input_text_tokens'])
            + Money::tokenCostNanodollars((int) $usage['input_image_tokens'], $rates['input_image_tokens'])
            + Money::tokenCostNanodollars((int) $usage['output_tokens'], $rates['output_tokens'])
            + Money::tokenCostNanodollars((int) $usage['reasoning_tokens'], $rates['reasoning_tokens']);

        return [
            'provider_cost' => $providerCost,
            'user_cost' => Money::withMarkup($providerCost),
        ];
    }
}
