<?php

namespace App\Support;

/**
 * Exact USD money in nanodollars (10^-9 USD) to match Pixelforge's 9-decimal strings.
 */
final class Money
{
    public const NANODOLLARS_PER_DOLLAR = 1_000_000_000;

    public const MARKUP_NUMERATOR = 5;

    public const MARKUP_DENOMINATOR = 4;

    /**
     * Cost for a token count at a rate of dollars-per-1M-tokens (decimal string).
     * tokens * rate_per_1m / 1_000_000 dollars = tokens * rate_per_1m * 1000 nanodollars
     * when rate is expressed with up to 2 decimal places as "5.00".
     *
     * rate string like "5.00" means $5.00 per 1M tokens.
     * cost_usd = tokens * rate / 1_000_000
     * nanodollars = tokens * rate_nanodollars / 1_000_000
     */
    public static function tokenCostNanodollars(int $tokens, string $ratePerMillionUsd): int
    {
        $rateNanodollars = self::parseUsdToNanodollars($ratePerMillionUsd);

        // tokens * rate_nanodollars / 1_000_000 — exact integer division is fine
        // because Pixelforge amounts are exact and never rounded.
        return intdiv($tokens * $rateNanodollars, 1_000_000);
    }

    public static function withMarkup(int $providerNanodollars): int
    {
        // provider * 1.25 = provider * 5 / 4
        return intdiv($providerNanodollars * self::MARKUP_NUMERATOR, self::MARKUP_DENOMINATOR);
    }

    public static function parseUsdToNanodollars(string $usd): int
    {
        $usd = trim($usd);

        if ($usd === '' || $usd === '0') {
            return 0;
        }

        $negative = str_starts_with($usd, '-');
        if ($negative) {
            $usd = substr($usd, 1);
        }

        if (! preg_match('/^\d+(\.\d+)?$/', $usd)) {
            throw new \InvalidArgumentException("Invalid USD amount: {$usd}");
        }

        [$whole, $fraction] = array_pad(explode('.', $usd, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 9), 9, '0');

        $value = ((int) $whole) * self::NANODOLLARS_PER_DOLLAR + (int) $fraction;

        return $negative ? -$value : $value;
    }

    public static function formatUsd(int $nanodollars, int $decimals = 9): string
    {
        $negative = $nanodollars < 0;
        $nanodollars = abs($nanodollars);

        $whole = intdiv($nanodollars, self::NANODOLLARS_PER_DOLLAR);
        $fraction = str_pad((string) ($nanodollars % self::NANODOLLARS_PER_DOLLAR), 9, '0', STR_PAD_LEFT);

        if ($decimals < 9) {
            $fraction = substr($fraction, 0, max(0, $decimals));
        }

        $formatted = $decimals > 0 ? "{$whole}.{$fraction}" : (string) $whole;

        return $negative ? "-{$formatted}" : $formatted;
    }

    public static function formatDisplay(int $nanodollars, int $decimals = 6): string
    {
        return '$'.self::formatUsd($nanodollars, $decimals);
    }

    public static function formatBalance(int $nanodollars): string
    {
        return self::formatDisplay($nanodollars, 2);
    }

    public static function dollarsToNanodollars(int|float|string $dollars): int
    {
        if (is_int($dollars)) {
            return $dollars * self::NANODOLLARS_PER_DOLLAR;
        }

        return self::parseUsdToNanodollars((string) $dollars);
    }
}
