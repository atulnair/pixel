<?php

namespace App\Services\Credits;

use Exception;
use App\Support\Money;

class InsufficientCreditsException extends Exception
{
    public function __construct(
        public readonly int $balance,
        public readonly int $required,
    ) {
        parent::__construct(sprintf(
            'Insufficient credits. Balance %s, need %s.',
            Money::formatDisplay($balance),
            Money::formatDisplay($required),
        ));
    }
}
