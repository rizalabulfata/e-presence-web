<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeacherStatsOverviewWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return int | array<string, int | null> | null
     */
    protected function getColumns(): int|array|null
    {
        return [
            'default' => 1,
            'sm' => 2,
            'xl' => 4,
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return app(DashboardMetricsService::class)->isTeacherScoped($user);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user) {
            return [];
        }

        $stats = app(DashboardMetricsService::class)->getTeacherStats($user);

        $rateColor = match (true) {
            $stats['total_students'] === 0 => 'gray',
            $stats['student_rate'] >= 85 => 'success',
            $stats['student_rate'] >= 70 => 'warning',
            default => 'danger',
        };

        return [
            Stat::make(
                __('dashboard.stats.my_students_present'),
                $stats['total_students'] > 0 ? $stats['student_rate'].'%' : '0%'
            )
                ->description(
                    $stats['total_students'] > 0
                        ? __('dashboard.stats.my_students_present_desc', [
                            'attended' => $stats['students_attended'],
                            'total' => $stats['total_students'],
                            'classes' => $stats['class_count'],
                        ])
                        : __('dashboard.context.no_classes_assigned')
                )
                ->descriptionIcon('heroicon-m-academic-cap')
                ->chart($stats['sparkline'])
                ->color($rateColor),

            Stat::make(
                __('dashboard.stats.my_classes_late_absent'),
                __('dashboard.stats.late_value', ['count' => $stats['students_late']])
            )
                ->description(__('dashboard.stats.my_classes_late_absent_desc', [
                    'absent' => $stats['students_absent'],
                    'leave' => $stats['students_sick'] + $stats['students_excused'],
                    'pending' => $stats['students_not_scanned'],
                ]))
                ->descriptionIcon('heroicon-m-clock')
                ->color($stats['students_late'] > 0 || $stats['students_absent'] > 0 ? 'warning' : 'success'),

            Stat::make(
                __('dashboard.stats.today_sessions'),
                (string) $stats['today_sessions']
            )
                ->description(__('dashboard.stats.today_sessions_desc', [
                    'homeroom' => $stats['homeroom_count'],
                    'subjects' => $stats['active_subjects'],
                ]))
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('info'),

            Stat::make(
                __('dashboard.stats.pending_leave_requests'),
                (string) $stats['pending_leaves']
            )
                ->description(__('dashboard.stats.pending_leave_desc'))
                ->descriptionIcon('heroicon-m-document-text')
                ->color($stats['pending_leaves'] > 0 ? 'warning' : 'success'),
        ];
    }
}
