<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Attendance\Services\DashboardMetricsService;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\Dashboard;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

class MultiSchoolOverviewTableWidget extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var array<int, array{active_students: int, attended_today: int, late_today: int, rate_today: float, online_devices: int, total_devices: int, open_anomalies: int}>
     */
    private array $summaryCache = [];

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isFoundation();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('dashboard.tables.multi_school_heading'))
            ->query(
                School::query()
                    ->where('is_active', true)
                    ->orderBy('name')
            )
            ->columns([
                TextColumn::make('code')
                    ->label(__('dashboard.tables.col_code'))
                    ->badge()
                    ->color('primary')
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('dashboard.tables.col_school'))
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('active_students')
                    ->label(__('dashboard.tables.col_students'))
                    ->state(fn (School $record): int => $this->summaryFor($record)['active_students'])
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('attendance_rate')
                    ->label(__('dashboard.tables.col_attendance_rate'))
                    ->state(fn (School $record): string => $this->summaryFor($record)['rate_today'].'%')
                    ->badge()
                    ->color(function (School $record): string {
                        $summary = $this->summaryFor($record);
                        if ($summary['active_students'] === 0) {
                            return 'gray';
                        }

                        return match (true) {
                            $summary['rate_today'] >= 85 => 'success',
                            $summary['rate_today'] >= 70 => 'warning',
                            default => 'danger',
                        };
                    })
                    ->alignEnd(),
                TextColumn::make('late_today')
                    ->label(__('dashboard.tables.col_late'))
                    ->state(fn (School $record): int => $this->summaryFor($record)['late_today'])
                    ->badge()
                    ->color(fn (School $record): string => $this->summaryFor($record)['late_today'] > 0 ? 'warning' : 'gray')
                    ->alignEnd(),
                TextColumn::make('devices_online')
                    ->label(__('dashboard.tables.col_devices'))
                    ->state(function (School $record): string {
                        $summary = $this->summaryFor($record);

                        return $summary['online_devices'].' / '.$summary['total_devices'];
                    })
                    ->badge()
                    ->color(function (School $record): string {
                        $summary = $this->summaryFor($record);
                        if ($summary['total_devices'] === 0) {
                            return 'gray';
                        }

                        return $summary['online_devices'] === $summary['total_devices'] ? 'success' : 'warning';
                    })
                    ->alignCenter(),
                TextColumn::make('open_anomalies')
                    ->label(__('dashboard.tables.col_anomalies'))
                    ->state(fn (School $record): int => $this->summaryFor($record)['open_anomalies'])
                    ->badge()
                    ->color(fn (School $record): string => $this->summaryFor($record)['open_anomalies'] > 0 ? 'danger' : 'success')
                    ->alignEnd(),
            ])
            ->recordActions([
                Action::make('switch_school')
                    ->label(__('dashboard.tables.action_switch_school'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('primary')
                    ->size('xs')
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->action(function (School $record): mixed {
                        session(['current_school_id' => $record->id]);
                        app(CurrentSchool::class)->set($record->id);

                        Notification::make()
                            ->success()
                            ->title(__('dashboard.context.school_switched', ['school' => $record->name]))
                            ->send();

                        return redirect(Dashboard::getUrl());
                    }),
            ])
            ->defaultPaginationPageOption(5)
            ->paginated([5, 10]);
    }

    /**
     * @return array{active_students: int, attended_today: int, late_today: int, rate_today: float, online_devices: int, total_devices: int, open_anomalies: int}
     */
    private function summaryFor(School $school): array
    {
        if (! isset($this->summaryCache[$school->id])) {
            $records = $this->getTableRecords();
            $items = $records instanceof Paginator ? collect($records->items()) : Collection::wrap($records);
            $schools = $items->filter(fn ($item): bool => $item instanceof School)->values();
            $this->summaryCache = app(DashboardMetricsService::class)->getMultiSchoolSummaries($schools);
        }

        return $this->summaryCache[$school->id] ?? app(DashboardMetricsService::class)->getPerSchoolSummary($school);
    }
}
