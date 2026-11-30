<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class UserUsageTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('By user')
            ->description('Ranked by credit spend.')
            ->queryStringIdentifier('usageUser')
            ->records(function (?string $sortColumn, ?string $sortDirection, ?string $search): Collection {
                $rows = collect(AdminAnalytics::byUser(1000))
                    ->map(fn (array $row): array => [
                        'id' => $row['user_id'],
                        'name' => $row['name'] ?? '—',
                        'email' => $row['email'] ?? '',
                        'generations' => $row['generations'],
                        'credit_spend' => $row['credit_spend_raw'],
                        'provider_cost' => $row['provider_cost_raw'],
                        'profit' => $row['profit_raw'],
                    ])
                    ->keyBy('id')
                    ->when(
                        filled($search),
                        fn (Collection $data): Collection => $data->filter(
                            fn (array $record): bool => str_contains(Str::lower($record['name']), Str::lower($search))
                                || str_contains(Str::lower($record['email']), Str::lower($search)),
                        ),
                    );

                return $rows->when(
                    filled($sortColumn),
                    fn (Collection $data): Collection => $data->sortBy(
                        $sortColumn,
                        SORT_REGULAR,
                        $sortDirection === 'desc',
                    ),
                    fn (Collection $data): Collection => $data->sortByDesc('credit_spend'),
                )->values()->keyBy('id');
            })
            ->columns([
                TextColumn::make('name')
                    ->label('User')
                    ->description(fn (array $record): string => $record['email'])
                    ->searchable()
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
            ->searchable()
            ->paginated(false)
            ->striped()
            ->emptyStateHeading('No user spend yet')
            ->emptyStateDescription('Users with succeeded generations will show here.');
    }
}
