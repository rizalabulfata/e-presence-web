<?php

namespace App\Filament\Resources\TimetableSessions;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Academic\Services\TimetableCopyService;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Filament\Resources\TimetableSessions\Pages\ManageAcademicYearTimetable;
use App\Filament\Resources\TimetableSessions\Pages\ManageTimetableSessions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TimetableSessionResource extends Resource
{
    protected static ?string $model = TimetableSession::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('admin.resources.timetable_session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.timetable_sessions');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.timetable_sessions');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.academic');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label(__('academic.timetable.academic_year'))
                    ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                    ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (callable $set) => $set('class_group_id', null)),
                Select::make('class_group_id')
                    ->label(__('academic.timetable.class_group'))
                    ->options(function (callable $get) {
                        $academicYearId = $get('academic_year_id');
                        if (! $academicYearId) {
                            return [];
                        }

                        return ClassGroup::query()
                            ->where('academic_year_id', $academicYearId)
                            ->orderBy('name')
                            ->pluck('name', 'id');
                    })
                    ->placeholder(fn (callable $get) => empty($get('academic_year_id')) ? __('academic.timetable.select_year_first') : __('academic.timetable.select_class'))
                    ->required()
                    ->searchable(),
                Select::make('subject_id')
                    ->label(__('academic.timetable.subject'))
                    ->options(fn () => Subject::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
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
                    ->required(),
                TimePicker::make('start_time')
                    ->label(__('academic.timetable.start_time'))
                    ->required(),
                TimePicker::make('end_time')
                    ->label(__('academic.timetable.end_time'))
                    ->required(),
                TextInput::make('room')
                    ->label(__('academic.timetable.room'))
                    ->placeholder(__('academic.timetable.room_placeholder'))
                    ->maxLength(100),
                Toggle::make('is_active')
                    ->label(__('academic.timetable.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day_of_week')
                    ->label(__('academic.timetable.day'))
                    ->formatStateUsing(fn (int $state): string => __('academic.days.'.$state) !== 'academic.days.'.$state ? __('academic.days.'.$state) : (string) $state)
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        1, 2, 3, 4 => 'primary',
                        5 => 'success',
                        6 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('time_window')
                    ->label(__('academic.timetable.col_time'))
                    ->state(fn (TimetableSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5))
                    ->sortable(query: fn ($query, $direction) => $query->orderBy('start_time', $direction)),
                TextColumn::make('classGroup.name')
                    ->label(__('academic.timetable.col_class'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('academicYear.name')
                    ->label(__('academic.timetable.academic_year'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('subject.name')
                    ->label(__('academic.timetable.subject'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('teacher.name')
                    ->label(__('academic.timetable.teacher'))
                    ->placeholder(__('academic.timetable.unassigned'))
                    ->searchable(),
                TextColumn::make('room')
                    ->label(__('academic.timetable.col_room'))
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label(__('academic.timetable.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label(__('academic.timetable.filter_year'))
                    ->options(fn () => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('day_of_week')
                    ->label(__('academic.timetable.filter_day'))
                    ->options(fn (): array => __('academic.days')),
                SelectFilter::make('class_group_id')
                    ->label(__('academic.timetable.filter_class'))
                    ->options(fn () => ClassGroup::query()
                        ->with('academicYear')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (ClassGroup $classGroup): array => [
                            $classGroup->id => $classGroup->academicYear
                                ? "{$classGroup->name} ({$classGroup->academicYear->name})"
                                : $classGroup->name,
                        ])
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('open_scan')
                    ->label(__('academic.timetable.action_scan'))
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (TimetableSession $record): string => url("/scan/{$record->subject?->unique_code}"))
                    ->openUrlInNewTab(),
                Action::make('mark_student')
                    ->label(__('academic.timetable.action_mark_student'))
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('academic.timetable.field_date'))
                            ->default(now()->toDateString())
                            ->required(),
                        Select::make('person_id')
                            ->label(__('academic.timetable.field_student'))
                            ->options(fn (TimetableSession $record) => $record->classGroup?->students()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id') ?? [])
                            ->required()
                            ->searchable(),
                        Select::make('status')
                            ->label(__('academic.timetable.field_status'))
                            ->options([
                                'present' => __('attendance.present'),
                                'late' => __('attendance.late'),
                                'sick' => __('attendance.sick'),
                                'excused' => __('attendance.excused'),
                                'absent' => __('academic.timetable.status_absent_label'),
                            ])
                            ->default('present')
                            ->required(),
                        TextInput::make('remarks')
                            ->label(__('academic.timetable.field_remarks'))
                            ->placeholder(__('academic.timetable.remarks_placeholder')),
                    ])
                    ->action(function (TimetableSession $record, array $data, SessionAttendanceService $service): void {
                        $service->recordTeacherRollCall(
                            $record,
                            $data['date'],
                            [
                                [
                                    'person_id' => (int) $data['person_id'],
                                    'status' => $data['status'],
                                    'remarks' => $data['remarks'] ?? null,
                                ],
                            ],
                            auth()->user()
                        );

                        Notification::make()
                            ->title(__('academic.timetable.notif_saved_title'))
                            ->body(__('academic.timetable.notif_saved_body'))
                            ->success()
                            ->send();
                    }),
                Action::make('sync_gate')
                    ->label(__('academic.timetable.action_sync_gate'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('academic.timetable.field_date'))
                            ->default(now()->toDateString())
                            ->required(),
                    ])
                    ->action(function (TimetableSession $record, array $data, SessionAttendanceService $service): void {
                        $school = $record->school ?? auth()->user()?->school;
                        if (! $school) {
                            return;
                        }

                        $service->deriveForDate($school, $data['date']);

                        Notification::make()
                            ->title(__('academic.timetable.notif_synced_title'))
                            ->body(__('academic.timetable.notif_synced_body'))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('copy_to_academic_year')
                        ->label(__('academic.timetable.copy.bulk_action'))
                        ->icon('heroicon-o-document-duplicate')
                        ->color('primary')
                        ->visible(fn (): bool => app(DataScope::class)->isWholeSchool())
                        ->modalHeading(__('academic.timetable.copy.bulk_modal_heading'))
                        ->modalDescription(__('academic.timetable.copy.bulk_modal_desc'))
                        ->schema([
                            Select::make('target_academic_year_id')
                                ->label(__('academic.timetable.copy.target_year'))
                                ->options(fn () => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id'))
                                ->required()
                                ->searchable(),
                            Toggle::make('create_missing_classes')
                                ->label(__('academic.timetable.copy.create_missing_classes'))
                                ->helperText(__('academic.timetable.copy.create_missing_classes_help'))
                                ->default(true),
                            Toggle::make('skip_existing')
                                ->label(__('academic.timetable.copy.skip_existing'))
                                ->helperText(__('academic.timetable.copy.skip_existing_help'))
                                ->default(true),
                        ])
                        ->action(function (Collection $records, array $data, TimetableCopyService $copyService): void {
                            $targetYear = AcademicYear::query()->find((int) $data['target_academic_year_id']);
                            if (! $targetYear) {
                                return;
                            }

                            $result = $copyService->copySessionsToAcademicYear($records, $targetYear, [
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
                        }),
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => app(DataScope::class)->isWholeSchool()),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with([
                'academicYear:id,name',
                'classGroup:id,name',
                'subject:id,name,code,unique_code',
                'teacher:id,name',
            ]);

        return app(DataScope::class)
            ->scopeTimetableSessions($query);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTimetableSessions::route('/'),
            'year-schedule' => ManageAcademicYearTimetable::route('/years/{record}'),
        ];
    }
}
