<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DailyRevenueChart;
use App\Filament\Widgets\DailyUsageTable;
use App\Filament\Widgets\GenerationStatusChart;
use App\Filament\Widgets\ProviderUsageTable;
use App\Filament\Widgets\UsageStatsOverview;
use App\Filament\Widgets\UserSpendChart;
use App\Filament\Widgets\UserUsageTable;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class UsageReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Usage / Profit';

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Usage & profit';

    protected ?string $subheading = 'Credit spend, Pixelforge provider cost, and margin by day and user.';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [
            UsageStatsOverview::class,
            DailyRevenueChart::class,
            UserSpendChart::class,
            GenerationStatusChart::class,
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [
            DailyUsageTable::class,
            UserUsageTable::class,
            ProviderUsageTable::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return [
            'md' => 2,
            'xl' => 2,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
