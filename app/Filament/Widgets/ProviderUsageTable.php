<?php

namespace App\Filament\Widgets;

use App\Services\Pixelforge\PixelforgeClient;
use App\Services\Pixelforge\PixelforgeException;
use App\Support\AdminAnalytics;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ProviderUsageTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /** @var array{description: string, days: Collection<string, array<string, mixed>>}|null */
    protected ?array $usageCache = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pixelforge usage reconcile')
            ->description(fn (): string => $this->usagePayload()['description'])
            ->queryStringIdentifier('usageProvider')
            ->records(function (?string $sortColumn, ?string $sortDirection): Collection {
                $rows = $this->usagePayload()['days'];

                return $rows->when(
                    filled($sortColumn),
                    fn (Collection $data): Collection => $data->sortBy(
                        $sortColumn,
                        SORT_REGULAR,
                        $sortDirection === 'desc',
                    ),
                    fn (Collection $data): Collection => $data->sortByDesc('date'),
                )->values()->keyBy('id');
            })
            ->columns([
                TextColumn::make('date')
                    ->label('Date')
                    ->sortable(),
                TextColumn::make('generations')
                    ->label('Gens')
                    ->alignEnd()
                    ->sortable()
                    ->numeric(),
                TextColumn::make('cost_usd')
                    ->label('cost_usd')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => Money::formatBalance((int) $state)),
            ])
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('No provider usage days')
            ->emptyStateDescription('Days with Pixelforge billed usage in the last 30 days appear here.');
    }

    /**
     * @return array{description: string, days: Collection<string, array<string, mixed>>}
     */
    protected function usagePayload(): array
    {
        if ($this->usageCache !== null) {
            return $this->usageCache;
        }

        try {
            $client = app(PixelforgeClient::class);
            $end = Carbon::now('UTC')->toDateString();
            $start = Carbon::now('UTC')->subDays(30)->toDateString();
            $usage = $client->usage($start, $end);
            $localProvider = AdminAnalytics::overview()['provider_cost'];
            $providerTotal = isset($usage['total']['cost_usd'])
                ? Money::parseUsdToNanodollars($usage['total']['cost_usd'])
                : 0;
            $match = $providerTotal === $localProvider
                ? 'Matches local provider total.'
                : 'Differs from local provider total '.Money::formatBalance($localProvider).'.';

            $days = collect($usage['data'] ?? [])
                ->filter(fn ($d) => (int) ($d['generations'] ?? 0) > 0
                    || Money::parseUsdToNanodollars($d['cost_usd'] ?? '0') > 0)
                ->map(fn ($d): array => [
                    'id' => $d['date'],
                    'date' => $d['date'],
                    'generations' => (int) $d['generations'],
                    'cost_usd' => Money::parseUsdToNanodollars($d['cost_usd']),
                ])
                ->keyBy('id');

            return $this->usageCache = [
                'description' => sprintf(
                    'GET /v1/usage %s → %s · provider total %s (%s gens). %s',
                    $usage['start_date'] ?? $start,
                    $usage['end_date'] ?? $end,
                    Money::formatBalance($providerTotal),
                    $usage['total']['generations'] ?? 0,
                    $match,
                ),
                'days' => $days,
            ];
        } catch (PixelforgeException $e) {
            return $this->usageCache = [
                'description' => 'Could not load Pixelforge usage: '.$e->userMessage(),
                'days' => collect(),
            ];
        }
    }
}
