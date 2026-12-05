<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TeacherClassAttendanceWatchlistWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 6,
    ];

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return app(DashboardMetricsService::class)->isTeacherScoped($user);
    }

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = auth()->user();
        $service = app(DashboardMetricsService::class);
        $dataScope = app(DataScope::class);

        $schoolIds = $user ? $service->scopedSchoolIds($user) : [];
        $allowedClassGroupIds = $user ? $dataScope->getAllowedClassGroupIds($user) : [];
        $today = $user ? $service->resolveToday($user)->toDateString() : now()->toDateString();

        $query = Person::withoutSchoolScope()
            ->whereIn('persons.school_id', $schoolIds === [] ? [0] : $schoolIds)
            ->where('persons.type', 'student')
            ->where('persons.status', 'active')
            ->with([
                'classGroup',
                'attendanceDays' => fn ($q) => $q->whereDate('date', $today),
            ])
            ->orderByRaw(
                "COALESCE((SELECT CASE ad.status WHEN 'absent' THEN 0 WHEN 'late' THEN 1 WHEN 'sick' THEN 2 WHEN 'excused' THEN 3 WHEN 'present' THEN 5 ELSE 4 END FROM attendance_days ad WHERE ad.person_id = persons.id AND DATE(ad.date) = ? LIMIT 1), 4) ASC",
                [$today]
            )
            ->orderBy('persons.name');

        if ($allowedClassGroupIds === []) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('persons.class_group_id', $allowedClassGroupIds);
        }

        return $table
            ->heading(__('dashboard.tables.teacher_watchlist_heading'))
            ->query($query)
            ->columns([
                TextColumn::make('identifier_number')
                    ->label(__('dashboard.tables.col_nis'))
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('name')
                    ->label(__('dashboard.tables.col_person'))
                    ->searchable()
                    ->weight('medium')
                    ->limit(26),
                TextColumn::make('classGroup.name')
                    ->label(__('dashboard.tables.col_class_group'))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('today_status')
                    ->label(__('dashboard.tables.col_status'))
                    ->state(function (Person $record): string {
                        $day = $record->attendanceDays->first();
                        if (! $day) {
                            return __('dashboard.charts.status_not_scanned');
                        }

                        return match ($day->status) {
                            'present' => __('dashboard.charts.status_present'),
                            'late' => __('dashboard.charts.status_late').' (+'.$day->late_minutes.'m)',
                            'sick' => __('dashboard.charts.status_sick'),
                            'excused' => __('dashboard.charts.status_excused'),
                            'absent' => __('dashboard.charts.status_absent'),
                            default => $day->status,
                        };
                    })
                    ->badge()
                    ->color(function (Person $record): string {
                        $day = $record->attendanceDays->first();
                        if (! $day) {
                            return 'gray';
                        }

                        return match ($day->status) {
                            'present' => 'success',
                            'late' => 'warning',
                            'sick', 'excused' => 'info',
                            'absent' => 'danger',
                            default => 'gray',
                        };
                    }),
                TextColumn::make('today_in_time')
                    ->label(__('dashboard.tables.col_checkin_time'))
                    ->state(fn (Person $record): string => $record->attendanceDays->first()?->in_time?->format('H:i') ?? '—')
                    ->alignEnd(),
            ])
            ->emptyStateHeading(__('dashboard.tables.no_students_in_scope'))
            ->paginated([5, 10]);
    }
}
