<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

class DailyUsageTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('By UTC day')
            ->description('Succeeded generations settled that day.')
            ->queryStringIdentifier('usageDay')
            ->records(function (?string $sortColumn, ?string $sortDirection): Collection {
                $rows = collect(AdminAnalytics::byDay())
                    ->map(fn (array $row): array => [
                        'id' => $row['day'],
                        'day' => $row['day'],
                        'generations' => $row['generations'],
                        'credit_spend' => $row['credit_spend_raw'],
                        'provider_cost' => $row['provider_cost_raw'],
                        'profit' => $row['profit_raw'],
                    ])
                    ->keyBy('id');

                return $rows->when(
                    filled($sortColumn),
                    fn (Collection $data): Collection => $data->sortBy(
                        $sortColumn,
                        SORT_REGULAR,
                        $sortDirection === 'desc',
                    ),
                    fn (Collection $data): Collection => $data->sortByDesc('day'),
                )->values()->keyBy('id');
            })
            ->columns([
                TextColumn::make('day')
                    ->label('Day (UTC)')
                    ->sortable(),
                TextColumn::make('generations')
                    ->label('Gens')
                    ->alignEnd()
                    ->sortable()
                    ->numeric(),
                TextColumn::make('credit_spend')
                    ->label('Credit spend')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => Money::formatBalance((int) $state))
                    ->color('warning'),
                TextColumn::make('provider_cost')
                    ->label('Provider')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => Money::formatBalance((int) $state)),
                TextColumn::make('profit')
                    ->label('Profit')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn ($state) => Money::formatBalance((int) $state))
                    ->color('success')
                    ->weight('medium'),
            ])
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('No succeeded generations yet')
            ->emptyStateDescription('Settled generations will appear here by UTC day.');
    }
}
