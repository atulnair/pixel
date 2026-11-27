<?php

namespace App\Filament\Pages;

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Services\Pixelforge\PixelforgeClient;
use App\Services\Pixelforge\PixelforgeException;
use App\Support\Money;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class UsageReport extends Page
{
    protected string $view = 'filament.pages.usage-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Usage / Profit';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

    /** @var list<array<string, mixed>> */
    public array $byDay = [];

    /** @var list<array<string, mixed>> */
    public array $byUser = [];

    /** @var array<string, mixed>|null */
    public ?array $providerUsage = null;

    public ?string $providerError = null;

    public string $totalCreditSpend = '0';

    public string $totalProviderCost = '0';

    public string $totalProfit = '0';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(PixelforgeClient $client): void
    {
        $dayBuckets = [];
        $userBuckets = [];

        Generation::query()
            ->with('user:id,name,email')
            ->where('status', GenerationStatus::Succeeded)
            ->whereNotNull('actual_cost')
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->get()
            ->each(function (Generation $generation) use (&$dayBuckets, &$userBuckets) {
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

                $userId = $generation->user_id;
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

        krsort($dayBuckets);

        $this->byDay = array_values(array_map(function (array $row) {
            return [
                'day' => $row['day'],
                'generations' => $row['generations'],
                'credit_spend' => Money::formatDisplay($row['credit_spend_raw']),
                'provider_cost' => Money::formatDisplay($row['provider_cost_raw']),
                'profit' => Money::formatDisplay($row['credit_spend_raw'] - $row['provider_cost_raw']),
                'credit_spend_raw' => $row['credit_spend_raw'],
                'provider_cost_raw' => $row['provider_cost_raw'],
            ];
        }, $dayBuckets));

        uasort($userBuckets, fn ($a, $b) => $b['credit_spend_raw'] <=> $a['credit_spend_raw']);

        $this->byUser = array_values(array_map(function (array $row) {
            return [
                'user_id' => $row['user_id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'generations' => $row['generations'],
                'credit_spend' => Money::formatDisplay($row['credit_spend_raw']),
                'provider_cost' => Money::formatDisplay($row['provider_cost_raw']),
                'profit' => Money::formatDisplay($row['credit_spend_raw'] - $row['provider_cost_raw']),
            ];
        }, $userBuckets));

        $totalCredit = (int) array_sum(array_column($this->byDay, 'credit_spend_raw'));
        $totalProvider = (int) array_sum(array_column($this->byDay, 'provider_cost_raw'));
        $this->totalCreditSpend = Money::formatDisplay($totalCredit);
        $this->totalProviderCost = Money::formatDisplay($totalProvider);
        $this->totalProfit = Money::formatDisplay($totalCredit - $totalProvider);

        try {
            $end = Carbon::now('UTC')->toDateString();
            $start = Carbon::now('UTC')->subDays(30)->toDateString();
            $usage = $client->usage($start, $end);
            $this->providerUsage = [
                'start_date' => $usage['start_date'] ?? $start,
                'end_date' => $usage['end_date'] ?? $end,
                'total_cost' => $usage['total']['cost_usd'] ?? '0',
                'total_cost_display' => isset($usage['total']['cost_usd'])
                    ? Money::formatDisplay(Money::parseUsdToNanodollars($usage['total']['cost_usd']))
                    : '$0.000000',
                'total_generations' => $usage['total']['generations'] ?? 0,
                'days' => collect($usage['data'] ?? [])->map(fn ($d) => [
                    'date' => $d['date'],
                    'generations' => $d['generations'],
                    'cost_usd' => $d['cost_usd'],
                    'cost_display' => Money::formatDisplay(Money::parseUsdToNanodollars($d['cost_usd'])),
                ])->all(),
                'matches_local' => isset($usage['total']['cost_usd'])
                    && Money::parseUsdToNanodollars($usage['total']['cost_usd']) === $totalProvider,
            ];
        } catch (PixelforgeException $e) {
            $this->providerError = $e->userMessage();
        }
    }
}
