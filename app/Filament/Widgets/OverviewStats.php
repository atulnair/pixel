<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Platform overview';

    protected ?string $description = 'Live totals across users, generations, and margin.';

    protected function getStats(): array
    {
        $overview = AdminAnalytics::overview();
        $spark = AdminAnalytics::creditSpendSparkline(7);

        return [
            Stat::make('Users', number_format($overview['users']))
                ->description(Money::formatBalance($overview['credits_outstanding']).' credits outstanding')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('Generations', number_format($overview['generations']))
                ->description($overview['succeeded'].' succeeded · '.$overview['failed'].' failed · '.$overview['open'].' open')
                ->descriptionIcon('heroicon-m-photo')
                ->color('info'),
            Stat::make('Credit spend', Money::formatBalance($overview['credit_spend']))
                ->description('What users were charged')
                ->descriptionIcon('heroicon-m-banknotes')
                ->chart($spark)
                ->chartColor('warning')
                ->color('warning'),
            Stat::make('Profit', Money::formatBalance($overview['profit']))
                ->description('After Pixelforge provider cost ('.Money::formatBalance($overview['provider_cost']).')')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
