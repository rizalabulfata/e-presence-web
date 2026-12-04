<?php

namespace App\Filament\Resources\TimetableSessions\Pages;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Academic\Services\TimetableCopyService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Override;

class ManageAcademicYearTimetable extends Page
{
    protected static string $resource = TimetableSessionResource::class;

    protected string $view = 'filament.resources.timetable-sessions.pages.manage-academic-year-timetable';

    public int $academicYearId;

    #[Url(as: 'mode')]
    public string $mode = 'view';

    #[Url(as: 'layout')]
    public string $layoutMode = 'sheet';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $rows = [];

    /**
     * @var array<int, string>
     */
    public array $validationErrors = [];

    public function mount(int|string $record): void
    {
        $this->authorizeAccess();

        $academicYear = $this->resolveRecord($record);
        $this->academicYearId = (int) $academicYear->id;

        if (! $this->canEdit()) {
            $this->mode = 'view';
        } elseif (! in_array($this->mode, ['view', 'edit'], true)) {
            $this->mode = 'edit';
        }

        if (! in_array($this->layoutMode, ['sheet', 'matrix'], true)) {
            $this->layoutMode = $this->mode === 'view' ? 'matrix' : 'sheet';
        } elseif ($this->mode === 'view' && request()->query('layout') === null) {
            $this->layoutMode = 'matrix';
        }

        $this->loadRows();
    }

    protected function resolveRecord(int|string $key): Model
    {
        return AcademicYear::query()->findOrFail($key);
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::getResource()::canViewAny(), 403);
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function canEdit(): bool
    {
        return app(DataScope::class)->isWholeSchool();
    }

    #[Computed]
    public function academicYear(): AcademicYear
    {
        return AcademicYear::query()->findOrFail($this->academicYearId);
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    #[Computed]
    public function academicYears(): Collection
    {
        return AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();
    }

    /**
     * @return Collection<int, ClassGroup>
     */
    #[Computed]
    public function classGroups(): Collection
    {
        return app(DataScope::class)
            ->scopeClassGroups(
                ClassGroup::query()
                    ->where('academic_year_id', $this->academicYearId)
                    ->orderBy('name')
            )
            ->get();
    }

    /**
     * @return Collection<int, Subject>
     */
    #[Computed]
    public function subjects(): Collection
    {
        return Subject::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'unique_code', 'name', 'default_teacher_id']);
    }

    /**
     * @return Collection<int, Person>
     */
    #[Computed]
    public function teachers(): Collection
    {
        return Person::query()
            ->whereIn('type', ['teacher', 'staff'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'identifier_number']);
    }

    /**
     * @return array<int|string, string>
     */
    #[Computed]
    public function days(): array
    {
        return __('academic.days');
    }

    /**
     * Map subject_id => default_teacher_id for client-side spreadsheet auto-fill.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function subjectDefaultTeacherMap(): array
    {
        return $this->subjects
            ->filter(fn (Subject $subject): bool => $subject->default_teacher_id !== null)
            ->mapWithKeys(fn (Subject $subject): array => [
                (string) $subject->id => (string) $subject->default_teacher_id,
            ])
            ->all();
    }

    /**
     * Return fresh subject default teachers and teacher options for the spreadsheet.
     *
     * @return array{
     *     subjectDefaults: array<string, string>,
     *     teachers: array<int, array{id: string, name: string}>,
     * }
     */
    public function getFreshSubjectDefaults(): array
    {
        unset($this->subjects, $this->teachers);

        return [
            'subjectDefaults' => $this->subjectDefaultTeacherMap,
            'teachers' => $this->teachers->map(fn (Person $teacher): array => [
                'id' => (string) $teacher->id,
                'name' => $teacher->name,
            ])->values()->all(),
        ];
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.timetable.grid.page_title', [
            'year' => $this->academicYear->name,
        ]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->mode === 'edit'
            ? __('academic.timetable.grid.subheading_edit')
            : __('academic.timetable.grid.subheading_view');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_list')
                ->label(__('academic.timetable.grid.back_to_list'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(TimetableSessionResource::getUrl('index')),

            Action::make('switch_mode')
                ->label(fn (): string => $this->mode === 'edit'
                    ? __('academic.timetable.grid.switch_to_view')
                    : __('academic.timetable.grid.switch_to_edit'))
                ->icon(fn (): string => $this->mode === 'edit' ? 'heroicon-o-eye' : 'heroicon-o-pencil-square')
                ->color(fn (): string => $this->mode === 'edit' ? 'gray' : 'primary')
                ->visible(fn (): bool => $this->canEdit())
                ->action(function (): void {
                    $this->mode = $this->mode === 'edit' ? 'view' : 'edit';
                    $this->layoutMode = $this->mode === 'edit' ? 'sheet' : 'matrix';
                    $this->dispatch('timetable-mode-changed', mode: $this->mode, layout: $this->layoutMode);
                }),

            Action::make('add_session_modal')
                ->label(__('academic.timetable.groups.action_add_session'))
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->visible(fn (): bool => $this->canEdit())
                ->modalHeading(__('academic.timetable.groups.add_session_modal_heading', [
                    'year' => $this->academicYear->name,
                ]))
                ->schema([
                    Select::make('class_group_id')
                        ->label(__('academic.timetable.class_group'))
                        ->options(fn () => $this->classGroups->pluck('name', 'id'))
                        ->required()
                        ->searchable(),
                    Select::make('subject_id')
                        ->label(__('academic.timetable.subject'))
                        ->options(fn () => $this->subjects->pluck('name', 'id'))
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
                        ->options(fn () => $this->teachers->pluck('name', 'id'))
                        ->nullable()
                        ->searchable(),
                    Select::make('day_of_week')
                        ->label(__('academic.timetable.day'))
                        ->options(fn (): array => $this->days)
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
                ->action(function (array $data): void {
                    TimetableSession::create([
                        'school_id' => $this->academicYear->school_id,
                        'academic_year_id' => $this->academicYearId,
                        'class_group_id' => (int) $data['class_group_id'],
                        'subject_id' => (int) $data['subject_id'],
                        'teacher_id' => ! empty($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                        'day_of_week' => (int) $data['day_of_week'],
                        'start_time' => substr((string) $data['start_time'], 0, 5),
                        'end_time' => substr((string) $data['end_time'], 0, 5),
                        'room' => ! empty($data['room']) ? trim((string) $data['room']) : null,
                        'is_active' => (bool) ($data['is_active'] ?? true),
                    ]);

                    $this->loadRows();
                    $this->dispatch('timetable-rows-reloaded', rows: $this->rows, classGroups: $this->classGroupsPayload());

                    Notification::make()
                        ->title(__('academic.timetable.groups.session_added_title'))
                        ->body(__('academic.timetable.groups.session_added_body', ['year' => $this->academicYear->name]))
                        ->success()
                        ->send();
                }),

            Action::make('copy_from_year')
                ->label(__('academic.timetable.copy.action_copy_from_year'))
                ->icon('heroicon-o-arrow-down-on-square-stack')
                ->color('gray')
                ->visible(fn (): bool => $this->canEdit())
                ->modalHeading(__('academic.timetable.copy.from_year_modal_heading', [
                    'year' => $this->academicYear->name,
                ]))
                ->modalDescription(__('academic.timetable.copy.from_year_modal_desc'))
                ->schema([
                    Select::make('source_academic_year_id')
                        ->label(__('academic.timetable.copy.source_year'))
                        ->options(fn () => AcademicYear::query()
                            ->whereKeyNot($this->academicYearId)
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
                ->action(function (array $data, TimetableCopyService $copyService): void {
                    $sourceYear = AcademicYear::query()->find((int) $data['source_academic_year_id']);
                    if (! $sourceYear || $sourceYear->id === $this->academicYearId) {
                        return;
                    }

                    $result = $copyService->copyAcademicYearSchedule($sourceYear, $this->academicYear, [
                        'only_active' => (bool) ($data['only_active'] ?? true),
                        'create_missing_classes' => (bool) ($data['create_missing_classes'] ?? true),
                        'skip_existing' => (bool) ($data['skip_existing'] ?? true),
                    ]);

                    unset($this->classGroups);
                    $this->loadRows();
                    $this->dispatch('timetable-rows-reloaded', rows: $this->rows, classGroups: $this->classGroupsPayload());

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

            Action::make('copy_schedule')
                ->label(__('academic.timetable.copy.action_copy_year'))
                ->icon('heroicon-o-document-duplicate')
                ->color('info')
                ->visible(fn (): bool => $this->canEdit())
                ->modalHeading(__('academic.timetable.copy.year_modal_heading', [
                    'year' => $this->academicYear->name,
                ]))
                ->modalDescription(__('academic.timetable.copy.year_modal_desc'))
                ->schema([
                    Select::make('target_academic_year_id')
                        ->label(__('academic.timetable.copy.target_year'))
                        ->options(fn () => AcademicYear::query()
                            ->whereKeyNot($this->academicYearId)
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
                ->action(function (array $data, TimetableCopyService $copyService): void {
                    $targetYear = AcademicYear::query()->find((int) $data['target_academic_year_id']);
                    if (! $targetYear) {
                        return;
                    }

                    $result = $copyService->copyAcademicYearSchedule($this->academicYear, $targetYear, [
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
                }),
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public function classGroupsPayload(): array
    {
        return app(DataScope::class)
            ->scopeClassGroups(
                ClassGroup::query()
                    ->where('academic_year_id', $this->academicYearId)
                    ->orderBy('name')
            )
            ->get(['id', 'name'])
            ->map(fn (ClassGroup $cg): array => [
                'id' => (string) $cg->id,
                'name' => $cg->name,
            ])
            ->values()
            ->all();
    }

    public function loadRows(): void
    {
        $query = TimetableSession::query()
            ->where('academic_year_id', $this->academicYearId)
            ->with(['classGroup', 'subject', 'teacher'])
            ->orderBy('class_group_id')
            ->orderBy('day_of_week')
            ->orderBy('start_time');

        app(DataScope::class)->scopeTimetableSessions($query);

        $this->rows = $query->get()->map(fn (TimetableSession $session): array => [
            'uid' => 'row-'.$session->id,
            'id' => $session->id,
            'class_group_id' => (string) $session->class_group_id,
            'day_of_week' => (string) $session->day_of_week,
            'start_time' => substr($session->start_time, 0, 5),
            'end_time' => substr($session->end_time, 0, 5),
            'subject_id' => (string) $session->subject_id,
            'teacher_id' => $session->teacher_id ? (string) $session->teacher_id : '',
            'room' => (string) ($session->room ?? ''),
            'is_active' => (bool) $session->is_active,
            'subject_unique_code' => $session->subject?->unique_code,
        ])->values()->all();

        $this->validationErrors = [];
    }

    public function switchAcademicYear(int $targetAcademicYearId): void
    {
        $target = AcademicYear::query()->findOrFail($targetAcademicYearId);

        $this->redirect(TimetableSessionResource::getUrl('year-schedule', [
            'record' => $target,
            'mode' => $this->mode,
            'layout' => $this->layoutMode,
        ]));
    }

    /**
     * Save all spreadsheet edits (create, update, and soft-delete removed rows) atomically.
     *
     * @param  array<int, array<string, mixed>>|null  $submittedRows
     * @return array{ok: bool, errors: array<int, string>}
     */
    public function saveSchedule(?array $submittedRows = null): array
    {
        abort_unless($this->canEdit(), 403);

        $rowsToSave = $submittedRows ?? $this->rows;
        $academicYear = $this->academicYear;
        $schoolId = (int) $academicYear->school_id;

        $validClassIds = ClassGroup::query()
            ->where('academic_year_id', $academicYear->id)
            ->pluck('id')
            ->mapWithKeys(fn (int $id): array => [$id => true])
            ->all();

        $validSubjects = Subject::query()
            ->get(['id', 'default_teacher_id'])
            ->keyBy('id');

        $validTeacherIds = Person::query()
            ->whereIn('type', ['teacher', 'staff'])
            ->pluck('id')
            ->mapWithKeys(fn (int $id): array => [$id => true])
            ->all();

        $existingSessions = TimetableSession::query()
            ->where('academic_year_id', $academicYear->id)
            ->with(['classGroup', 'subject'])
            ->withCount('attendances')
            ->get()
            ->keyBy('id');

        $errors = [];
        $normalizedRows = [];
        $keptIds = [];

        foreach ($rowsToSave as $index => $rawRow) {
            $rowNumber = $index + 1;

            $id = ! empty($rawRow['id']) ? (int) $rawRow['id'] : null;
            $classGroupId = ! empty($rawRow['class_group_id']) ? (int) $rawRow['class_group_id'] : 0;
            $dayOfWeek = ! empty($rawRow['day_of_week']) ? (int) $rawRow['day_of_week'] : 0;
            $startTime = $this->normalizeTime((string) ($rawRow['start_time'] ?? ''));
            $endTime = $this->normalizeTime((string) ($rawRow['end_time'] ?? ''));
            $subjectId = ! empty($rawRow['subject_id']) ? (int) $rawRow['subject_id'] : 0;
            $teacherId = ! empty($rawRow['teacher_id']) ? (int) $rawRow['teacher_id'] : null;
            $room = trim((string) ($rawRow['room'] ?? ''));
            $isActive = array_key_exists('is_active', $rawRow) ? (bool) $rawRow['is_active'] : true;

            if ($id !== null && ! $existingSessions->has($id)) {
                $errors[] = __('academic.timetable.grid.err_invalid_session', ['row' => $rowNumber]);

                continue;
            }

            if (! isset($validClassIds[$classGroupId])) {
                $errors[] = __('academic.timetable.grid.err_class_required', ['row' => $rowNumber]);
            }

            if ($dayOfWeek < 1 || $dayOfWeek > 7) {
                $errors[] = __('academic.timetable.grid.err_day_required', ['row' => $rowNumber]);
            }

            if ($startTime === null || $endTime === null) {
                $errors[] = __('academic.timetable.grid.err_time_format', ['row' => $rowNumber]);
            } elseif ($startTime >= $endTime) {
                $errors[] = __('academic.timetable.grid.err_time_order', ['row' => $rowNumber]);
            }

            if (! $validSubjects->has($subjectId)) {
                $errors[] = __('academic.timetable.grid.err_subject_required', ['row' => $rowNumber]);
            }

            if ($teacherId !== null && ! isset($validTeacherIds[$teacherId])) {
                $errors[] = __('academic.timetable.grid.err_invalid_teacher', ['row' => $rowNumber]);
            }

            if ($id !== null) {
                $keptIds[$id] = true;
            }

            $normalizedRows[] = [
                'id' => $id,
                'class_group_id' => $classGroupId,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'subject_id' => $subjectId,
                'teacher_id' => $teacherId,
                'room' => $room !== '' ? mb_substr($room, 0, 100) : null,
                'is_active' => $isActive,
            ];
        }

        // Prevent deleting sessions that already have attendance records.
        $sessionsToDelete = $existingSessions->filter(
            fn (TimetableSession $session): bool => ! isset($keptIds[$session->id])
        );

        foreach ($sessionsToDelete as $session) {
            if ((int) $session->attendances_count > 0) {
                $errors[] = __('academic.timetable.grid.err_delete_has_attendance', [
                    'class' => $session->classGroup?->name ?? '-',
                    'subject' => $session->subject?->name ?? '-',
                    'time' => substr($session->start_time, 0, 5),
                ]);
            }
        }

        if ($errors !== []) {
            $this->rows = array_map(fn (array $row): array => [
                'uid' => $row['uid'] ?? (string) Str::uuid(),
                'id' => $row['id'] ?? null,
                'class_group_id' => (string) ($row['class_group_id'] ?? ''),
                'day_of_week' => (string) ($row['day_of_week'] ?? ''),
                'start_time' => (string) ($row['start_time'] ?? ''),
                'end_time' => (string) ($row['end_time'] ?? ''),
                'subject_id' => (string) ($row['subject_id'] ?? ''),
                'teacher_id' => (string) ($row['teacher_id'] ?? ''),
                'room' => (string) ($row['room'] ?? ''),
                'is_active' => (bool) ($row['is_active'] ?? true),
                'subject_unique_code' => $row['subject_unique_code'] ?? null,
            ], $rowsToSave);

            $this->validationErrors = $errors;

            Notification::make()
                ->title(__('academic.timetable.grid.save_failed_title'))
                ->body(implode("\n", array_slice($errors, 0, 5)))
                ->danger()
                ->persistent()
                ->send();

            return ['ok' => false, 'errors' => $errors];
        }

        $createdCount = 0;
        $updatedCount = 0;
        $deletedCount = 0;

        DB::transaction(function () use (
            $normalizedRows,
            $existingSessions,
            $sessionsToDelete,
            $schoolId,
            $academicYear,
            &$createdCount,
            &$updatedCount,
            &$deletedCount,
        ): void {
            foreach ($sessionsToDelete as $session) {
                $session->delete();
                $deletedCount++;
            }

            foreach ($normalizedRows as $row) {
                if ($row['id'] !== null && $existingSessions->has($row['id'])) {
                    /** @var TimetableSession $session */
                    $session = $existingSessions->get($row['id']);
                    $session->fill([
                        'class_group_id' => $row['class_group_id'],
                        'subject_id' => $row['subject_id'],
                        'teacher_id' => $row['teacher_id'],
                        'day_of_week' => $row['day_of_week'],
                        'start_time' => $row['start_time'],
                        'end_time' => $row['end_time'],
                        'room' => $row['room'],
                        'is_active' => $row['is_active'],
                    ]);

                    if ($session->isDirty()) {
                        $session->save();
                        $updatedCount++;
                    }
                } else {
                    TimetableSession::create([
                        'school_id' => $schoolId,
                        'academic_year_id' => $academicYear->id,
                        'class_group_id' => $row['class_group_id'],
                        'subject_id' => $row['subject_id'],
                        'teacher_id' => $row['teacher_id'],
                        'day_of_week' => $row['day_of_week'],
                        'start_time' => $row['start_time'],
                        'end_time' => $row['end_time'],
                        'room' => $row['room'],
                        'is_active' => $row['is_active'],
                    ]);
                    $createdCount++;
                }
            }
        });

        $this->loadRows();

        Notification::make()
            ->title(__('academic.timetable.grid.save_success_title'))
            ->body(__('academic.timetable.grid.save_success_body', [
                'created' => $createdCount,
                'updated' => $updatedCount,
                'deleted' => $deletedCount,
            ]))
            ->success()
            ->send();

        return ['ok' => true, 'errors' => []];
    }

    private function normalizeTime(string $time): ?string
    {
        $trimmed = trim($time);
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $trimmed, $matches)) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
    }
}
