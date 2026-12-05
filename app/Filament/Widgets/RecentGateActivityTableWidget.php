<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentGateActivityTableWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    /**
     * @var int | string | array<string, int | null>
     */
    protected int|string|array $columnSpan = [
        'default' => 1,
        'md' => 2,
        'xl' => 7,
    ];

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        $service = app(DashboardMetricsService::class);

        return ! $service->isTeacherScoped($user) && ! $service->isMultiSchoolAggregate($user);
    }

    public function table(Table $table): Table
    {
        /** @var User|null $user */
        $user = auth()->user();
        $service = app(DashboardMetricsService::class);
        $schoolIds = $user ? $service->scopedSchoolIds($user) : [];
        $today = $user ? $service->resolveToday($user)->toDateString() : now()->toDateString();

        return $table
            ->heading(__('dashboard.tables.recent_gate_heading'))
            ->query(
                AttendanceEvent::withoutSchoolScope()
                    ->whereIn('school_id', $schoolIds === [] ? [0] : $schoolIds)
                    ->whereDate('scanned_at', $today)
                    ->with(['person.classGroup', 'device'])
                    ->orderByDesc('scanned_at')
                    ->limit(15)
            )
            ->columns([
                TextColumn::make('scanned_at')
                    ->label(__('dashboard.tables.col_time'))
                    ->dateTime('H:i:s')
                    ->sortable(),
                TextColumn::make('person.name')
                    ->label(__('dashboard.tables.col_person'))
                    ->default(__('dashboard.tables.unknown_person'))
                    ->weight('medium')
                    ->limit(28),
                TextColumn::make('group_or_role')
                    ->label(__('dashboard.tables.col_group'))
                    ->state(function (AttendanceEvent $record): string {
                        if (! $record->person) {
                            return '—';
                        }

                        if ($record->person->type === 'student') {
                            return $record->person->classGroup->name ?? __('admin.resources.student');
                        }

                        return $record->person->type === 'teacher'
                            ? __('roster.teachers.types.teacher')
                            : __('roster.teachers.types.staff');
                    })
                    ->badge()
                    ->color('gray'),
                TextColumn::make('device.name')
                    ->label(__('dashboard.tables.col_device'))
                    ->default('—')
                    ->limit(20),
                TextColumn::make('status')
                    ->label(__('dashboard.tables.col_status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'rejected' => 'danger',
                        'duplicate' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'accepted' => __('dashboard.tables.status_accepted'),
                        'rejected' => __('dashboard.tables.status_rejected'),
                        'duplicate' => __('dashboard.tables.status_duplicate'),
                        default => $state,
                    }),
            ])
            ->emptyStateHeading(__('dashboard.tables.no_gate_events'))
            ->paginated([5]);
    }
}
