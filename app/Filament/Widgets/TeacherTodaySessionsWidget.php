<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Authorization\Services\DataScope;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TeacherTodaySessionsWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = [
        'default' => 1,
        'lg' => 6,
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
        $today = $user ? $service->resolveToday($user) : now();
        $todayDate = $today->toDateString();

        $query = TimetableSession::withoutSchoolScope()
            ->whereIn('school_id', $schoolIds === [] ? [0] : $schoolIds)
            ->where('day_of_week', $today->dayOfWeekIso)
            ->where('is_active', true)
            ->with(['subject', 'classGroup'])
            ->withCount([
                'attendances as today_marked_count' => fn ($q) => $q->whereDate('date', $todayDate),
            ])
            ->orderBy('start_time');

        if ($user) {
            $dataScope->scopeTimetableSessions($query, $user);
        } else {
            $query->whereRaw('1 = 0');
        }

        return $table
            ->heading(__('dashboard.tables.teacher_sessions_heading'))
            ->query($query)
            ->columns([
                TextColumn::make('time_slot')
                    ->label(__('dashboard.tables.col_session_time'))
                    ->state(fn (TimetableSession $record): string => substr((string) $record->start_time, 0, 5).' – '.substr((string) $record->end_time, 0, 5))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('subject.name')
                    ->label(__('dashboard.tables.col_subject'))
                    ->weight('medium')
                    ->limit(24),
                TextColumn::make('classGroup.name')
                    ->label(__('dashboard.tables.col_class_group'))
                    ->badge()
                    ->color('primary'),
                TextColumn::make('room')
                    ->label(__('dashboard.tables.col_room'))
                    ->default('—'),
                TextColumn::make('today_marked_count')
                    ->label(__('dashboard.tables.col_recorded'))
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->alignEnd(),
            ])
            ->recordActions([
                Action::make('open_scan')
                    ->label(__('dashboard.tables.action_scan'))
                    ->icon('heroicon-o-qr-code')
                    ->color('primary')
                    ->size('xs')
                    ->visible(fn (TimetableSession $record): bool => filled($record->subject->unique_code))
                    ->url(fn (TimetableSession $record): string => url("/scan/{$record->subject->unique_code}")),
            ])
            ->emptyStateHeading(__('dashboard.tables.no_sessions_today'))
            ->paginated([5]);
    }
}
