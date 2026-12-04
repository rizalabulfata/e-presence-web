<?php

namespace App\Filament\Resources\TimetableSessions\Pages;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Academic\Services\TimetableCopyService;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Authorization\Services\DataScope;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\TimetableSessions\Components\AcademicYearScheduleGroupsTable;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Livewire as LivewireComponent;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Override;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageTimetableSessions extends ManageRecords
{
    protected static string $resource = TimetableSessionResource::class;

    protected string $view = 'filament.resources.timetable-sessions.pages.manage-timetable-sessions';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('timetable_sections')
                    ->contained(false)
                    ->persistTabInQueryString('view')
                    ->tabs([
                        Tab::make(__('academic.timetable.tabs.academic_years'))
                            ->key('years')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->schema([
                                LivewireComponent::make(AcademicYearScheduleGroupsTable::class),
                            ]),
                        Tab::make(__('academic.timetable.tabs.sessions'))
                            ->key('sessions')
                            ->icon(Heroicon::OutlinedListBullet)
                            ->schema([
                                EmbeddedTable::make(),
                            ]),
                    ]),
            ]);
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected function getHeaderActions(): array
    {
        $schoolId = app(CurrentSchool::class)->get();
        $canManage = app(DataScope::class)->isWholeSchool();

        return [
            CreateAction::make()
                ->label(__('academic.timetable.add_session'))
                ->visible(fn (): bool => $canManage)
                ->after(fn () => $this->dispatch('refresh-academic-year-groups')),

            Action::make('open_year_spreadsheet')
                ->label(__('academic.timetable.groups.header_open_excel'))
                ->icon('heroicon-o-table-cells')
                ->color('primary')
                ->outlined()
                ->visible(fn (): bool => $canManage)
                ->modalHeading(__('academic.timetable.groups.open_excel_modal_heading'))
                ->modalDescription(__('academic.timetable.groups.open_excel_modal_desc'))
                ->schema([
                    Select::make('academic_year_id')
                        ->label(__('academic.timetable.academic_year'))
                        ->options(fn () => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->pluck('name', 'id'))
                        ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id')
                            ?? AcademicYear::query()->orderByDesc('start_date')->value('id'))
                        ->required()
                        ->searchable(),
                ])
                ->action(function (array $data): void {
                    $year = AcademicYear::query()->find((int) $data['academic_year_id']);
                    if (! $year) {
                        return;
                    }

                    $this->redirect(TimetableSessionResource::getUrl('year-schedule', [
                        'record' => $year,
                        'mode' => 'edit',
                    ]));
                }),

            Action::make('copy_year_schedule')
                ->label(__('academic.timetable.copy.header_action'))
                ->icon('heroicon-o-document-duplicate')
                ->color('info')
                ->visible(fn (): bool => $canManage)
                ->modalHeading(__('academic.timetable.copy.header_modal_heading'))
                ->modalDescription(__('academic.timetable.copy.year_modal_desc'))
                ->schema([
                    Select::make('source_academic_year_id')
                        ->label(__('academic.timetable.copy.source_year'))
                        ->options(fn () => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id'))
                        ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                        ->required()
                        ->searchable(),
                    Select::make('target_academic_year_id')
                        ->label(__('academic.timetable.copy.target_year'))
                        ->options(fn () => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id'))
                        ->different('source_academic_year_id')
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
                    $targetYear = AcademicYear::query()->find((int) $data['target_academic_year_id']);

                    if (! $sourceYear || ! $targetYear || $sourceYear->id === $targetYear->id) {
                        Notification::make()
                            ->title(__('academic.timetable.copy.same_year_error'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $result = $copyService->copyAcademicYearSchedule($sourceYear, $targetYear, [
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

                    $this->dispatch('refresh-academic-year-groups');
                }),

            Action::make('import_timetable')
                ->label(__('academic.timetable.import_csv'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading(__('academic.timetable.import_modal_heading'))
                ->modalDescription(__('academic.timetable.import_modal_desc'))
                ->schema([
                    Select::make('academic_year_id')
                        ->label(__('academic.timetable.academic_year'))
                        ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                        ->default(fn () => AcademicYear::query()->where('is_active', true)->value('id'))
                        ->required()
                        ->searchable(),

                    FileUpload::make('file')
                        ->label(__('academic.timetable.import_file_label'))
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->required()
                        ->disk('local')
                        ->directory('temp-timetable-imports')
                        ->helperText(__('academic.timetable.import_file_help')),
                ])
                ->action(function (array $data) use ($schoolId): void {
                    $this->processTimetableImport($data, (int) $schoolId);
                }),

            Action::make('download_template')
                ->label(__('academic.timetable.download_template'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadTemplate()),

            Action::make('derive_all_gate')
                ->label(__('academic.timetable.derive_all_gate'))
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->schema([
                    DatePicker::make('date')
                        ->label(__('academic.timetable.select_date'))
                        ->default(now()->toDateString())
                        ->required(),
                ])
                ->action(function (array $data, SessionAttendanceService $service): void {
                    $school = auth()->user()?->school;
                    if (! $school) {
                        Notification::make()
                            ->title(__('academic.timetable.derive_failed_title'))
                            ->body(__('academic.timetable.derive_failed_body'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $results = $service->deriveForDate($school, $data['date']);

                    Notification::make()
                        ->title(__('academic.timetable.derive_success_title'))
                        ->body(__('academic.timetable.derive_success_body', ['count' => $results->count()]))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['class_name', 'subject_code', 'teacher_nip_or_name', 'day_of_week', 'start_time', 'end_time', 'room']);
            fputcsv($handle, ['7-A', 'MTK', 'NIP-198501012010011001', '1', '07:30', '09:00', 'Ruang 7A']);
            fputcsv($handle, ['7-A', 'IPA', 'NIP-198802022012012002', 'Senin', '09:15', '10:45', 'Lab IPA']);
            fputcsv($handle, ['7-B', 'BIN', '', 'Selasa', '07:30', '09:00', 'Ruang 7B']);
            fclose($handle);
        }, 'template-jadwal-pelajaran.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function processTimetableImport(array $data, int $schoolId): void
    {
        $filePath = $data['file'] ?? null;
        $academicYearId = (int) $data['academic_year_id'];

        if (! $filePath || ! Storage::disk('local')->exists($filePath)) {
            Notification::make()->title(__('academic.timetable.err_csv_missing'))->danger()->send();

            return;
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $handle = fopen($fullPath, 'r');

        if (! $handle) {
            Storage::disk('local')->delete($filePath);
            Notification::make()->title(__('academic.timetable.err_csv_unreadable'))->danger()->send();

            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            Storage::disk('local')->delete($filePath);
            Notification::make()->title(__('academic.timetable.err_csv_empty'))->warning()->send();

            return;
        }

        $headerMap = [];
        foreach ($header as $idx => $col) {
            $colClean = strtolower(trim($col, " \t\n\r\0\x0B\"'"));
            $headerMap[$colClean] = $idx;
        }

        $daysMap = [
            'senin' => 1,
            'monday' => 1,
            '1' => 1,
            'selasa' => 2,
            'tuesday' => 2,
            '2' => 2,
            'rabu' => 3,
            'wednesday' => 3,
            '3' => 3,
            'kamis' => 4,
            'thursday' => 4,
            '4' => 4,
            'jumat' => 5,
            'friday' => 5,
            '5' => 5,
            'sabtu' => 6,
            'saturday' => 6,
            '6' => 6,
            'minggu' => 7,
            'sunday' => 7,
            '7' => 7,
        ];

        $successCount = 0;
        $errors = [];
        $rowNum = 1;

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (empty(array_filter($row))) {
                    continue;
                }

                $className = trim((string) ($row[$headerMap['class_name'] ?? 0] ?? ''));
                $subjectCode = trim((string) ($row[$headerMap['subject_code'] ?? 1] ?? ''));
                $teacherIdent = trim((string) ($row[$headerMap['teacher_nip_or_name'] ?? 2] ?? ''));
                $dayRaw = strtolower(trim((string) ($row[$headerMap['day_of_week'] ?? 3] ?? '')));
                $startTime = trim((string) ($row[$headerMap['start_time'] ?? 4] ?? ''));
                $endTime = trim((string) ($row[$headerMap['end_time'] ?? 5] ?? ''));
                $room = trim((string) ($row[$headerMap['room'] ?? 6] ?? ''));

                if (empty($className) || empty($subjectCode) || empty($dayRaw) || empty($startTime) || empty($endTime)) {
                    $errors[] = __('academic.timetable.err_row_required', ['row' => $rowNum]);

                    continue;
                }

                $classGroup = ClassGroup::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $academicYearId)
                    ->where('name', $className)
                    ->first();

                if (! $classGroup) {
                    $errors[] = __('academic.timetable.err_row_class_missing', [
                        'row' => $rowNum,
                        'class' => $className,
                    ]);

                    continue;
                }

                $subject = Subject::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where(function ($q) use ($subjectCode) {
                        $q->where('code', $subjectCode)
                            ->orWhere('name', $subjectCode);
                    })
                    ->first();

                if (! $subject) {
                    $errors[] = __('academic.timetable.err_row_subject_missing', [
                        'row' => $rowNum,
                        'subject' => $subjectCode,
                    ]);

                    continue;
                }

                $teacherId = null;
                if (! empty($teacherIdent)) {
                    $teacher = Person::withoutSchoolScope()
                        ->where('school_id', $schoolId)
                        ->where(function ($q) use ($teacherIdent) {
                            $q->where('identifier_number', $teacherIdent)
                                ->orWhere('name', 'like', "%{$teacherIdent}%");
                        })
                        ->first();
                    $teacherId = $teacher?->id;
                }

                $teacherId ??= $subject->default_teacher_id;

                $dayOfWeek = $daysMap[$dayRaw] ?? (int) $dayRaw;
                if ($dayOfWeek < 1 || $dayOfWeek > 7) {
                    $errors[] = __('academic.timetable.err_row_invalid_day', [
                        'row' => $rowNum,
                        'day' => $dayRaw,
                    ]);

                    continue;
                }

                TimetableSession::create([
                    'school_id' => $schoolId,
                    'academic_year_id' => $academicYearId,
                    'class_group_id' => $classGroup->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacherId,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'room' => $room ?: null,
                    'is_active' => true,
                ]);

                $successCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            Storage::disk('local')->delete($filePath);

            Notification::make()
                ->title(__('academic.timetable.err_import_failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        fclose($handle);
        Storage::disk('local')->delete($filePath);

        if (count($errors) > 0) {
            Notification::make()
                ->title(__('academic.timetable.import_partial_title', [
                    'success' => $successCount,
                    'failed' => count($errors),
                ]))
                ->body(implode("\n", array_slice($errors, 0, 5)))
                ->warning()
                ->persistent()
                ->send();
        } else {
            Notification::make()
                ->title(__('academic.timetable.import_success_title', ['success' => $successCount]))
                ->success()
                ->send();
        }

        $this->dispatch('refresh-academic-year-groups');
    }
}
