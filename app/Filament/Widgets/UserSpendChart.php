<?php

namespace App\Filament\Widgets;

use App\Support\AdminAnalytics;
use Filament\Widgets\ChartWidget;

class UserSpendChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 1,
        'default' => 1,
    ];

    protected ?string $heading = 'Spend by user';

    protected ?string $description = 'Top users by credit spend (succeeded gens).';

    protected ?string $maxHeight = '280px';

    protected string $color = 'warning';

    protected function getData(): array
    {
        $users = AdminAnalytics::byUser(8);

        if ($users === []) {
            return [
                'datasets' => [
                    [
                        'label' => 'Credit spend',
                        'data' => [0],
                        'backgroundColor' => ['#f59e0b'],
                    ],
                ],
                'labels' => ['No data'],
            ];
        }

        $palette = [
            '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6',
            '#ec4899', '#14b8a6', '#ef4444', '#64748b',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Credit spend',
                    'data' => array_map(
                        fn (array $row) => AdminAnalytics::nanoToDollars($row['credit_spend_raw']),
                        $users,
                    ),
                    'backgroundColor' => array_slice($palette, 0, count($users)),
                    'borderWidth' => 0,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => array_map(
                fn (array $row) => $row['name'] ?: ($row['email'] ?: 'User #'.$row['user_id']),
                $users,
            ),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
