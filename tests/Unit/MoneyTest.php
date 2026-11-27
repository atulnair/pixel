<?php

use App\Support\Money;

it('parses usd strings to nanodollars exactly', function () {
    expect(Money::parseUsdToNanodollars('0.046125000'))->toBe(46_125_000);
    expect(Money::parseUsdToNanodollars('5.00'))->toBe(5_000_000_000);
});

it('formats nanodollars back to usd strings', function () {
    expect(Money::formatUsd(46_125_000))->toBe('0.046125000');
    expect(Money::formatUsd(5_000_000_000))->toBe('5.000000000');
});

it('computes token costs without float drift', function () {
    // 6450 tokens at $40.00 / 1M = 0.258000000
    expect(Money::tokenCostNanodollars(6450, '40.00'))->toBe(258_000_000);
});

it('applies 25% markup exactly', function () {
    expect(Money::withMarkup(100))->toBe(125);
    expect(Money::withMarkup(258_000_000))->toBe(322_500_000);
});
