<?php

namespace App\Filament\Resources\TimetableSessions\Components;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Academic\Services\TimetableCopyService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class AcademicYearScheduleGroupsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;
    use RestrictsFileUploadsToSchemaComponents;

    #[On('refresh-academic-year-groups')]
    public function refreshGroups(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        $dataScope = app(DataScope::class);
        $canManage = $dataScope->isWholeSchool();

        return $table
            ->query(
                AcademicYear::query()
                    ->withCount([
                        'classGroups',
                        'timetableSessions as sessions_count' => fn (Builder $query) => $dataScope->scopeTimetableSessions($query),
                        'timetableSessions as active_sessions_count' => fn (Builder $query) => $dataScope->scopeTimetableSessions(
                            $query->where('is_active', true)
                        ),
                    ])
                    ->orderByDesc('is_active')
                    ->orderByDesc('start_date')
            )
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.timetable.academic_year'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('period')
                    ->label(__('academic.timetable.groups.period'))
                    ->state(fn (AcademicYear $record): string => $record->start_date->format('d M Y').' - '.$record->end_date->format('d M Y')),
                IconColumn::make('is_active')
                    ->label(__('academic.timetable.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('class_groups_count')
                    ->label(__('academic.timetable.groups.col_classes_count'))
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('sessions_count')
                    ->label(__('academic.timetable.groups.col_sessions_count'))
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('active_sessions_count')
                    ->label(__('academic.timetable.groups.col_active_sessions_count'))
                    ->badge()
                    ->color('success')
                    ->sortable(),
            ])
            ->recordUrl(fn (AcademicYear $record): string => TimetableSessionResource::getUrl('year-schedule', [
                'record' => $record,
                'mode' => $canManage ? 'edit' : 'view',
            ]))
            ->recordActions([
                Action::make('add_session')
                    ->label(__('academic.timetable.groups.action_add_session'))
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(fn (): bool => $canManage)
                    ->modalHeading(fn (?AcademicYear $record): string => __('academic.timetable.groups.add_session_modal_heading', ['year' => $record?->name ?? '']))
                    ->schema(fn (?AcademicYear $record): array => [
                        Select::make('class_group_id')
                            ->label(__('academic.timetable.class_group'))
                            ->options(fn () => $record
                                ? ClassGroup::query()
                                    ->where('academic_year_id', $record->id)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                : [])
                            ->required()
                            ->searchable(),
                        Select::make('subject_id')
                            ->label(__('academic.timetable.subject'))
                            ->options(fn () => Subject::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                if (! $state) {
                                    return;
                                }

                                $defaultTeacherId = Subject::query()->whereKey($state)->value('default_teacher_id');
                                if ($defaultTeacherId) {
                                    $set('teacher_id', $defaultTeacherId);
                                }
                            }),
                        Select::make('teacher_id')
                            ->label(__('academic.timetable.teacher'))
                            ->options(fn () => Person::query()
                                ->whereIn('type', ['teacher', 'staff'])
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->nullable()
                            ->searchable(),
                        Select::make('day_of_week')
                            ->label(__('academic.timetable.day'))
                            ->options(fn (): array => __('academic.days'))
                            ->required()
                            ->searchable(),
                        TimePicker::make('start_time')
                            ->label(__('academic.timetable.start_time'))
                            ->default('07:30')
                            ->required(),
                        TimePicker::make('end_time')
                            ->label(__('academic.timetable.end_time'))
                            ->default('09:00')
                            ->required(),
                        TextInput::make('room')
                            ->label(__('academic.timetable.room'))
                            ->placeholder(__('academic.timetable.room_placeholder'))
                            ->maxLength(100),
                        Toggle::make('is_active')
                            ->label(__('academic.timetable.is_active'))
                            ->default(true),
                    ])
                    ->action(function (AcademicYear $record, array $data): void {
                        $schoolId = (int) ($record->school_id ?? app(CurrentSchool::class)->get());

                        TimetableSession::create([
                            'school_id' => $schoolId,
                            'academic_year_id' => $record->id,
                            'class_group_id' => (int) $data['class_group_id'],
                            'subject_id' => (int) $data['subject_id'],
                            'teacher_id' => ! empty($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                            'day_of_week' => (int) $data['day_of_week'],
                            'start_time' => substr((string) $data['start_time'], 0, 5),
                            'end_time' => substr((string) $data['end_time'], 0, 5),
                            'room' => ! empty($data['room']) ? trim((string) $data['room']) : null,
                            'is_active' => (bool) ($data['is_active'] ?? true),
                        ]);

                        Notification::make()
                            ->title(__('academic.timetable.groups.session_added_title'))
                            ->body(__('academic.timetable.groups.session_added_body', ['year' => $record->name]))
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),
                Action::make('view_schedule')
                    ->label(__('academic.timetable.groups.action_view'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (AcademicYear $record): string => TimetableSessionResource::getUrl('year-schedule', [
                        'record' => $record,
                        'mode' => 'view',
                    ])),
                Action::make('edit_schedule')
                    ->label(__('academic.timetable.groups.action_edit'))
                    ->icon('heroicon-o-table-cells')
                    ->color('primary')
                    ->visible(fn (): bool => $canManage)
                    ->url(fn (AcademicYear $record): string => TimetableSessionResource::getUrl('year-schedule', [
                        'record' => $record,
                        'mode' => 'edit',
                    ])),
                Action::make('copy_schedule')
                    ->label(__('academic.timetable.copy.action_copy_year'))
                    ->icon('heroicon-o-document-duplicate')
                    ->color('info')
                    ->visible(fn (?AcademicYear $record): bool => $canManage && ($record === null || (int) ($record->sessions_count ?? 0) > 0))
                    ->modalHeading(fn (?AcademicYear $record): string => __('academic.timetable.copy.year_modal_heading', ['year' => $record?->name ?? '']))
                    ->modalDescription(__('academic.timetable.copy.year_modal_desc'))
                    ->schema(fn (?AcademicYear $record): array => [
                        Select::make('target_academic_year_id')
                            ->label(__('academic.timetable.copy.target_year'))
                            ->options(fn () => AcademicYear::query()
                                ->when($record !== null, fn (Builder $query) => $query->whereKeyNot($record->id))
                                ->orderByDesc('start_date')
                                ->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        Toggle::make('only_active')
                            ->label(__('academic.timetable.copy.only_active'))
                            ->default(true),
                        Toggle::make('create_missing_classes')
                            ->label(__('academic.timetable.copy.create_missing_classes'))
                            ->helperText(__('academic.timetable.copy.create_missing_classes_help'))
                            ->default(true),
                        Toggle::make('skip_existing')
                            ->label(__('academic.timetable.copy.skip_existing'))
                            ->helperText(__('academic.timetable.copy.skip_existing_help'))
                            ->default(true),
                    ])
                    ->action(function (AcademicYear $record, array $data, TimetableCopyService $copyService): void {
                        $targetYear = AcademicYear::query()->find((int) $data['target_academic_year_id']);
                        if (! $targetYear) {
                            return;
                        }

                        $result = $copyService->copyAcademicYearSchedule($record, $targetYear, [
                            'only_active' => (bool) ($data['only_active'] ?? true),
                            'create_missing_classes' => (bool) ($data['create_missing_classes'] ?? true),
                            'skip_existing' => (bool) ($data['skip_existing'] ?? true),
                        ]);

                        Notification::make()
                            ->title(__('academic.timetable.copy.success_title'))
                            ->body(__('academic.timetable.copy.success_body', [
                                'copied' => $result['copied'],
                                'skipped' => $result['skipped_duplicate'] + $result['skipped_missing_class'],
                                'classes' => $result['classes_created'],
                            ]))
                            ->success()
                            ->send();

                        $this->resetTable();
                    }),
            ]);
    }

    public function render(): View
    {
        return view('filament.resources.timetable-sessions.components.academic-year-schedule-groups-table');
    }
}
