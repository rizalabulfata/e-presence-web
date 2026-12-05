<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SchoolStatsOverviewWidget extends StatsOverviewWidget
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

        return ! app(DashboardMetricsService::class)->isTeacherScoped($user);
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

        $service = app(DashboardMetricsService::class);
        $role = $service->primaryRole($user);
        $stats = $service->getSchoolStats($user);

        $studentRateColor = match (true) {
            $stats['total_students'] === 0 => 'gray',
            $stats['student_rate'] >= 85 => 'success',
            $stats['student_rate'] >= 70 => 'warning',
            default => 'danger',
        };

        $studentStat = Stat::make(
            __('dashboard.stats.student_attendance_today'),
            $stats['total_students'] > 0 ? $stats['student_rate'].'%' : '0%'
        )
            ->description(
                $stats['total_students'] > 0
                    ? __('dashboard.stats.student_attendance_desc', [
                        'attended' => $stats['students_attended'],
                        'total' => $stats['total_students'],
                    ])
                    : __('dashboard.stats.no_active_students')
            )
            ->descriptionIcon('heroicon-m-academic-cap')
            ->chart($stats['sparkline'])
            ->color($studentRateColor);

        $lateStat = Stat::make(
            __('dashboard.stats.late_absent_today'),
            __('dashboard.stats.late_value', ['count' => $stats['students_late']])
        )
            ->description(__('dashboard.stats.late_absent_desc', [
                'absent' => $stats['students_absent'],
                'leave' => $stats['students_sick'] + $stats['students_excused'],
                'pending' => $stats['students_not_scanned'],
            ]))
            ->descriptionIcon('heroicon-m-clock')
            ->color($stats['students_late'] > 0 || $stats['students_absent'] > 0 ? 'warning' : 'success');

        $staffStat = Stat::make(
            __('dashboard.stats.staff_attendance_today'),
            $stats['total_staff'] > 0 ? $stats['staff_rate'].'%' : '0%'
        )
            ->description(
                $stats['total_staff'] > 0
                    ? __('dashboard.stats.staff_attendance_desc', [
                        'attended' => $stats['staff_attended'],
                        'total' => $stats['total_staff'],
                    ])
                    : __('dashboard.stats.no_active_staff')
            )
            ->descriptionIcon('heroicon-m-briefcase')
            ->color($stats['staff_rate'] >= 85 || $stats['total_staff'] === 0 ? 'info' : 'warning');

        $fourthStat = match ($role) {
            RoleEnum::Foundation => Stat::make(
                __('dashboard.stats.foundation_alerts_title'),
                __('dashboard.stats.foundation_alerts_value', ['count' => $stats['open_anomalies']])
            )
                ->description(__('dashboard.stats.foundation_alerts_desc', [
                    'schools' => $stats['active_schools'],
                    'online' => $stats['online_devices'],
                    'devices' => $stats['total_devices'],
                ]))
                ->descriptionIcon('heroicon-m-shield-exclamation')
                ->color($stats['open_anomalies'] > 0 ? 'danger' : 'success'),

            RoleEnum::Staff => Stat::make(
                __('dashboard.stats.card_operations_title'),
                ($stats['total_students'] > 0
                    ? round((max(0, $stats['total_students'] - $stats['students_without_card']) / $stats['total_students']) * 100, 1).'%'
                    : '0%')
            )
                ->description(__('dashboard.stats.card_operations_desc', [
                    'active' => $stats['active_cards'],
                    'stock' => $stats['unassigned_stock'],
                    'missing' => $stats['students_without_card'],
                ]))
                ->descriptionIcon('heroicon-m-credit-card')
                ->color($stats['students_without_card'] > 0 ? 'warning' : 'success'),

            default => Stat::make(
                __('dashboard.stats.attention_needed'),
                __('dashboard.stats.attention_items', [
                    'count' => $stats['open_anomalies'] + $stats['open_card_reports'] + $stats['pending_leaves'],
                ])
            )
                ->description(__('dashboard.stats.attention_desc', [
                    'anomalies' => $stats['open_anomalies'],
                    'card_reports' => $stats['open_card_reports'],
                    'leave' => $stats['pending_leaves'],
                ]))
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color(($stats['open_anomalies'] + $stats['open_card_reports'] + $stats['pending_leaves']) > 0 ? 'danger' : 'success'),
        };

        return [
            $studentStat,
            $lateStat,
            $staffStat,
            $fourthStat,
        ];
    }
}
