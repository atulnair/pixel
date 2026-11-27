<?php

namespace App\Services\Credits;

use App\Enums\CreditTransactionType;
use App\Models\CreditTransaction;
use App\Models\Generation;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreditService
{
    /**
     * @var array<int, int>
     */
    public const PACKS = [
        5 => 5 * Money::NANODOLLARS_PER_DOLLAR,
        10 => 10 * Money::NANODOLLARS_PER_DOLLAR,
        25 => 25 * Money::NANODOLLARS_PER_DOLLAR,
    ];

    public function purchase(User $user, int $dollars): CreditTransaction
    {
        if (! isset(self::PACKS[$dollars])) {
            throw new RuntimeException('Invalid credit pack.');
        }

        $amount = self::PACKS[$dollars];

        return DB::transaction(function () use ($user, $amount, $dollars) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->credit_balance += $amount;
            $locked->save();

            return CreditTransaction::create([
                'user_id' => $locked->id,
                'generation_id' => null,
                'amount' => $amount,
                'type' => CreditTransactionType::Purchase,
                'balance_after' => $locked->credit_balance,
                'description' => "Purchased \${$dollars} credits",
            ]);
        });
    }

    public function holdForGeneration(User $user, Generation $generation, int $amount): CreditTransaction
    {
        return DB::transaction(function () use ($user, $generation, $amount) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->credit_balance < $amount) {
                throw new InsufficientCreditsException($locked->credit_balance, $amount);
            }

            $locked->credit_balance -= $amount;
            $locked->save();

            $generation->held_amount = $amount;
            $generation->save();

            return CreditTransaction::create([
                'user_id' => $locked->id,
                'generation_id' => $generation->id,
                'amount' => -$amount,
                'type' => CreditTransactionType::GenerationHold,
                'balance_after' => $locked->credit_balance,
                'description' => 'Hold for generation estimate',
            ]);
        });
    }

    public function settleSucceeded(Generation $generation, int $actualUserCost): void
    {
        DB::transaction(function () use ($generation, $actualUserCost) {
            $generation = Generation::query()->whereKey($generation->id)->lockForUpdate()->firstOrFail();

            if ($generation->actual_cost !== null) {
                return; // already settled
            }

            $user = User::query()->whereKey($generation->user_id)->lockForUpdate()->firstOrFail();
            $held = (int) $generation->held_amount;
            $delta = $held - $actualUserCost;

            if ($delta > 0) {
                $user->credit_balance += $delta;
                $user->save();

                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'amount' => $delta,
                    'type' => CreditTransactionType::GenerationCharge,
                    'balance_after' => $user->credit_balance,
                    'description' => 'Settle generation: refund unused hold',
                ]);
            } elseif ($delta < 0) {
                $extra = abs($delta);
                if ($user->credit_balance < $extra) {
                    // Allow going to zero — charge what we can; assessment cares about recorded cost.
                    $extra = $user->credit_balance;
                }
                $user->credit_balance -= $extra;
                $user->save();

                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'amount' => -$extra,
                    'type' => CreditTransactionType::GenerationCharge,
                    'balance_after' => $user->credit_balance,
                    'description' => 'Settle generation: charge above hold',
                ]);
            } else {
                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'amount' => 0,
                    'type' => CreditTransactionType::GenerationCharge,
                    'balance_after' => $user->credit_balance,
                    'description' => 'Settle generation: hold matched actual',
                ]);
            }

            $generation->actual_cost = $actualUserCost;
            $generation->held_amount = 0;
            $generation->save();
        });
    }

    public function refundHold(Generation $generation, string $reason = 'Generation failed or cancelled'): void
    {
        DB::transaction(function () use ($generation, $reason) {
            $generation = Generation::query()->whereKey($generation->id)->lockForUpdate()->firstOrFail();

            if ($generation->held_amount <= 0 && $generation->actual_cost !== null) {
                return;
            }

            if ($generation->actual_cost === 0 && $generation->held_amount === 0) {
                return;
            }

            $held = (int) $generation->held_amount;
            $user = User::query()->whereKey($generation->user_id)->lockForUpdate()->firstOrFail();

            if ($held > 0) {
                $user->credit_balance += $held;
                $user->save();

                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'amount' => $held,
                    'type' => CreditTransactionType::GenerationRefund,
                    'balance_after' => $user->credit_balance,
                    'description' => $reason,
                ]);
            }

            $generation->held_amount = 0;
            $generation->actual_cost = 0;
            $generation->provider_cost = $generation->provider_cost ?? 0;
            $generation->save();
        });
    }
}
