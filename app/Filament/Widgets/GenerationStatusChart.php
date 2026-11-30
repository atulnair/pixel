<?php

namespace App\Filament\Widgets;

use App\Enums\GenerationStatus;
use App\Support\AdminAnalytics;
use Filament\Widgets\ChartWidget;

class GenerationStatusChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 1,
    ];

    protected ?string $heading = 'Generation status';

    protected ?string $description = 'All-time status mix.';

    protected ?string $maxHeight = '280px';

    protected string $color = 'info';

    protected function getData(): array
    {
        $breakdown = AdminAnalytics::statusBreakdown();

        $order = [
            GenerationStatus::Succeeded->value => ['label' => 'Succeeded', 'color' => '#10b981'],
            GenerationStatus::Failed->value => ['label' => 'Failed', 'color' => '#ef4444'],
            GenerationStatus::Processing->value => ['label' => 'Processing', 'color' => '#3b82f6'],
            GenerationStatus::Queued->value => ['label' => 'Queued', 'color' => '#f59e0b'],
            GenerationStatus::PendingSubmit->value => ['label' => 'Pending', 'color' => '#94a3b8'],
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($order as $status => $meta) {
            $count = $breakdown[$status] ?? 0;
            if ($count === 0) {
                continue;
            }
            $labels[] = $meta['label'];
            $data[] = $count;
            $colors[] = $meta['color'];
        }

        if ($data === []) {
            return [
                'datasets' => [
                    [
                        'data' => [1],
                        'backgroundColor' => ['#e2e8f0'],
                    ],
                ],
                'labels' => ['No generations'],
            ];
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'cutout' => '62%',
        ];
    }
}
