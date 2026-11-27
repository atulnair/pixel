<?php

namespace App\Enums;

enum CreditTransactionType: string
{
    case Purchase = 'purchase';
    case GenerationHold = 'generation_hold';
    case GenerationCharge = 'generation_charge';
    case GenerationRefund = 'generation_refund';
}
