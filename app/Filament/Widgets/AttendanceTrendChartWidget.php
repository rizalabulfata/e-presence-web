<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class AttendanceTrendChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 7,
        'xl' => 8,
    ];

    protected ?string $maxHeight = '290px';

    public ?string $filter = '7';

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    public function getHeading(): ?string
    {
        $user = auth()->user();
        if ($user instanceof User && app(DashboardMetricsService::class)->isTeacherScoped($user)) {
            return __('dashboard.charts.trend_heading_teacher');
        }

        return __('dashboard.charts.trend_heading');
    }

    public function getDescription(): ?string
    {
        return __('dashboard.charts.trend_description');
    }

    /**
     * @return array<scalar, scalar> | null
     */
    protected function getFilters(): ?array
    {
        return [
            '7' => __('dashboard.charts.filter_7d'),
            '14' => __('dashboard.charts.filter_14d'),
            '30' => __('dashboard.charts.filter_30d'),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $days = in_array((int) $this->filter, [7, 14, 30], true) ? (int) $this->filter : 7;
        $trend = app(DashboardMetricsService::class)->getAttendanceTrend($user, $days);

        return [
            'labels' => $trend['labels'],
            'datasets' => [
                [
                    'label' => __('dashboard.charts.series_present'),
                    'data' => $trend['present'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => __('dashboard.charts.series_late'),
                    'data' => $trend['late'],
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => __('dashboard.charts.series_absent_leave'),
                    'data' => $trend['absent_leave'],
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.08)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed> | null
     */
    protected function getOptions(): ?array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
