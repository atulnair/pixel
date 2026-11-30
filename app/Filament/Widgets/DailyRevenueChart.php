<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class DailyRevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Daily revenue (UTC)';

    protected ?string $description = 'Credit spend, provider cost, and profit — last 14 days.';

    protected ?string $maxHeight = '280px';

    protected string $color = 'success';

    protected function getData(): array
    {
        $series = AdminAnalytics::dailySeries(14);

        return [
            'datasets' => [
                [
                    'label' => 'Credit spend',
                    'data' => array_map(
                        fn (array $row) => AdminAnalytics::nanoToDollars($row['credit_spend_raw']),
                        $series,
                    ),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Provider cost',
                    'data' => array_map(
                        fn (array $row) => AdminAnalytics::nanoToDollars($row['provider_cost_raw']),
                        $series,
                    ),
                    'borderColor' => '#64748b',
                    'backgroundColor' => 'rgba(100, 116, 139, 0.12)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Profit',
                    'data' => array_map(
                        fn (array $row) => AdminAnalytics::nanoToDollars($row['profit_raw']),
                        $series,
                    ),
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.18)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_map(
                fn (array $row) => Carbon::parse($row['day'])->format('M j'),
                $series,
            ),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array|RawJs|null
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
