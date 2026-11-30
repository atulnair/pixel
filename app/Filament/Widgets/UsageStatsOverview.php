<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UsageStatsOverview extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Totals';

    protected ?string $description = 'Succeeded generations only — credit spend is what users paid.';

    protected function getStats(): array
    {
        $overview = AdminAnalytics::overview();
        $usersWithSpend = count(AdminAnalytics::byUser(1000));
        $margin = $overview['credit_spend'] > 0
            ? round(($overview['profit'] / $overview['credit_spend']) * 100, 1)
            : 0.0;

        return [
            Stat::make('Credit spend', Money::formatBalance($overview['credit_spend']))
                ->description('What users were charged')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('warning'),
            Stat::make('Provider cost', Money::formatBalance($overview['provider_cost']))
                ->description('Pixelforge billed us')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('gray'),
            Stat::make('Profit', Money::formatBalance($overview['profit']))
                ->description("{$margin}% margin · 25% markup")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Volume', number_format($overview['succeeded']))
                ->description("Succeeded gens · {$usersWithSpend} paying users")
                ->descriptionIcon('heroicon-m-photo')
                ->color('info'),
        ];
    }
}
