<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Models\User;
use Filament\Widgets\ChartWidget;

class TodayAttendanceBreakdownChartWidget extends ChartWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 5,
        'xl' => 4,
    ];

    protected ?string $maxHeight = '290px';

    public static function canView(): bool
    {
        return auth()->user() instanceof User;
    }

    public function getHeading(): ?string
    {
        $user = auth()->user();
        if ($user instanceof User && app(DashboardMetricsService::class)->isTeacherScoped($user)) {
            return __('dashboard.charts.breakdown_heading_teacher');
        }

        return __('dashboard.charts.breakdown_heading');
    }

    public function getDescription(): ?string
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        $today = app(DashboardMetricsService::class)->resolveToday($user)->translatedFormat('d M Y');

        return __('dashboard.charts.breakdown_description', ['date' => $today]);
    }

    protected function getType(): string
    {
        return 'doughnut';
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

        $breakdown = app(DashboardMetricsService::class)->getTodayBreakdown($user);

        return [
            'labels' => [
                __('dashboard.charts.status_present'),
                __('dashboard.charts.status_late'),
                __('dashboard.charts.status_sick'),
                __('dashboard.charts.status_excused'),
                __('dashboard.charts.status_absent'),
                __('dashboard.charts.status_not_scanned'),
            ],
            'datasets' => [
                [
                    'data' => [
                        $breakdown['present'],
                        $breakdown['late'],
                        $breakdown['sick'],
                        $breakdown['excused'],
                        $breakdown['absent'],
                        $breakdown['not_scanned'],
                    ],
                    'backgroundColor' => [
                        '#10b981',
                        '#f59e0b',
                        '#3b82f6',
                        '#6366f1',
                        '#ef4444',
                        '#9ca3af',
                    ],
                    'borderWidth' => 0,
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
            'cutout' => '64%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'boxWidth' => 12,
                        'padding' => 12,
                    ],
                ],
            ],
        ];
    }
}
