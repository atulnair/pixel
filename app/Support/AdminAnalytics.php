<?php

namespace App\Support;

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class AdminAnalytics
{
    /**
     * @return array{
     *     users: int,
     *     generations: int,
     *     succeeded: int,
     *     failed: int,
     *     open: int,
     *     credit_spend: int,
     *     provider_cost: int,
     *     profit: int,
     *     credits_outstanding: int
     * }
     */
    public static function overview(): array
    {
        $succeeded = Generation::query()
            ->where('status', GenerationStatus::Succeeded)
            ->whereNotNull('actual_cost')
            ->get(['actual_cost', 'provider_cost']);

        $credit = (int) $succeeded->sum(fn (Generation $g) => (int) $g->actual_cost);
        $provider = (int) $succeeded->sum(fn (Generation $g) => (int) ($g->provider_cost ?? 0));

        $statusCounts = Generation::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $succeededCount = (int) ($statusCounts[GenerationStatus::Succeeded->value] ?? 0);
        $failedCount = (int) ($statusCounts[GenerationStatus::Failed->value] ?? 0);
        $openCount = (int) Generation::query()
            ->whereIn('status', [
                GenerationStatus::PendingSubmit,
                GenerationStatus::Queued,
                GenerationStatus::Processing,
            ])
            ->count();

        return [
            'users' => User::query()->count(),
            'generations' => (int) $statusCounts->sum(),
            'succeeded' => $succeededCount,
            'failed' => $failedCount,
            'open' => $openCount,
            'credit_spend' => $credit,
            'provider_cost' => $provider,
            'profit' => $credit - $provider,
            'credits_outstanding' => (int) User::query()->sum('credit_balance'),
        ];
    }

    /**
     * @return list<array{day: string, generations: int, credit_spend_raw: int, provider_cost_raw: int, profit_raw: int}>
     */
    public static function byDay(?int $limitDays = null): array
    {
        $dayBuckets = [];

        Generation::query()
            ->where('status', GenerationStatus::Succeeded)
            ->whereNotNull('actual_cost')
            ->whereNotNull('completed_at')
            ->orderBy('completed_at')
            ->get(['actual_cost', 'provider_cost', 'completed_at'])
            ->each(function (Generation $generation) use (&$dayBuckets) {
                $day = $generation->completed_at->copy()->utc()->toDateString();
                $credit = (int) $generation->actual_cost;
                $provider = (int) ($generation->provider_cost ?? 0);

                $dayBuckets[$day] ??= [
                    'day' => $day,
                    'generations' => 0,
                    'credit_spend_raw' => 0,
                    'provider_cost_raw' => 0,
                ];
                $dayBuckets[$day]['generations']++;
                $dayBuckets[$day]['credit_spend_raw'] += $credit;
                $dayBuckets[$day]['provider_cost_raw'] += $provider;
            });

        ksort($dayBuckets);

        $rows = array_values(array_map(function (array $row) {
            return [
                'day' => $row['day'],
                'generations' => $row['generations'],
                'credit_spend_raw' => $row['credit_spend_raw'],
                'provider_cost_raw' => $row['provider_cost_raw'],
                'profit_raw' => $row['credit_spend_raw'] - $row['provider_cost_raw'],
            ];
        }, $dayBuckets));

        if ($limitDays !== null && count($rows) > $limitDays) {
            return array_slice($rows, -$limitDays);
        }

        return $rows;
    }

    /**
     * Fill every UTC day in a window (zeros for empty days) for smoother charts.
     *
     * @return list<array{day: string, generations: int, credit_spend_raw: int, provider_cost_raw: int, profit_raw: int}>
     */
    public static function dailySeries(int $days = 14): array
    {
        $byDay = collect(self::byDay())->keyBy('day');
        $end = Carbon::now('UTC')->startOfDay();
        $start = $end->copy()->subDays($days - 1);
        $series = [];

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $key = $cursor->toDateString();
            $row = $byDay->get($key);

            $series[] = [
                'day' => $key,
                'generations' => $row['generations'] ?? 0,
                'credit_spend_raw' => $row['credit_spend_raw'] ?? 0,
                'provider_cost_raw' => $row['provider_cost_raw'] ?? 0,
                'profit_raw' => $row['profit_raw'] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @return list<array{user_id: int, name: ?string, email: ?string, generations: int, credit_spend_raw: int, provider_cost_raw: int, profit_raw: int}>
     */
    public static function byUser(int $limit = 10): array
    {
        $userBuckets = [];

        Generation::query()
            ->with('user:id,name,email')
            ->where('status', GenerationStatus::Succeeded)
            ->whereNotNull('actual_cost')
            ->get(['user_id', 'actual_cost', 'provider_cost'])
            ->each(function (Generation $generation) use (&$userBuckets) {
                $userId = $generation->user_id;
                $credit = (int) $generation->actual_cost;
                $provider = (int) ($generation->provider_cost ?? 0);

                $userBuckets[$userId] ??= [
                    'user_id' => $userId,
                    'name' => $generation->user?->name,
                    'email' => $generation->user?->email,
                    'generations' => 0,
                    'credit_spend_raw' => 0,
                    'provider_cost_raw' => 0,
                ];
                $userBuckets[$userId]['generations']++;
                $userBuckets[$userId]['credit_spend_raw'] += $credit;
                $userBuckets[$userId]['provider_cost_raw'] += $provider;
            });

        uasort($userBuckets, fn ($a, $b) => $b['credit_spend_raw'] <=> $a['credit_spend_raw']);

        $rows = array_values(array_map(function (array $row) {
            return [
                'user_id' => $row['user_id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'generations' => $row['generations'],
                'credit_spend_raw' => $row['credit_spend_raw'],
                'provider_cost_raw' => $row['provider_cost_raw'],
                'profit_raw' => $row['credit_spend_raw'] - $row['provider_cost_raw'],
            ];
        }, $userBuckets));

        return array_slice($rows, 0, $limit);
    }

    /**
     * @return array<string, int>
     */
    public static function statusBreakdown(): array
    {
        return Generation::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    public static function nanoToDollars(int $nanodollars): float
    {
        return round($nanodollars / Money::NANODOLLARS_PER_DOLLAR, 6);
    }

    /**
     * Last N day credit spend values for sparkline charts (dollars).
     *
     * @return list<float>
     */
    public static function creditSpendSparkline(int $days = 7): array
    {
        return Collection::make(self::dailySeries($days))
            ->map(fn (array $row) => self::nanoToDollars($row['credit_spend_raw']))
            ->values()
            ->all();
    }
}
