<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Academic\Services\TimetableCopyService;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use App\Filament\Resources\TimetableSessions\Components\AcademicYearScheduleGroupsTable;
use App\Filament\Resources\TimetableSessions\Pages\ManageAcademicYearTimetable;
use App\Filament\Resources\TimetableSessions\Pages\ManageTimetableSessions;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMA Harapan',
        'code' => 'SMAHRP',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->otherSchool = School::create([
        'name' => 'SMA Sebelah',
        'code' => 'SMASBL',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->year2025 = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2025/2026',
        'start_date' => '2025-07-01',
        'end_date' => '2026-06-30',
        'is_active' => false,
    ]);

    $this->year2026 = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->otherSchoolYear = AcademicYear::create([
        'school_id' => $this->otherSchool->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade10 = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 10',
        'level' => 10,
    ]);

    $this->class10A2025 = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'grade_id' => $this->grade10->id,
        'name' => '10-A',
    ]);

    $this->admin = User::create([
        'name' => 'Admin Harapan',
        'email' => 'admin@smahrp.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'school_admin',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->teacherUser = User::create([
        'name' => 'Ibu Sari',
        'email' => 'sari@smahrp.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'homeroom_teacher',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->teacherSari = Person::create([
        'school_id' => $this->school->id,
        'user_id' => $this->teacherUser->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-9001',
        'name' => 'Ibu Sari',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->teacherBudi = Person::create([
        'school_id' => $this->school->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-9002',
        'name' => 'Pak Budi',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->mathSubject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'MTK',
        'name' => 'Matematika',
        'default_teacher_id' => $this->teacherSari->id,
        'is_active' => true,
    ]);

    $this->physicsSubject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'FIS',
        'name' => 'Fisika',
        'default_teacher_id' => null,
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($this->school->id);
});

test('subject default teacher can be managed in filament and auto fills timetable form and csv import', function () {
    $this->actingAs($this->admin);

    // 1. Can create subject with default_teacher_id via ManageSubjects
    Livewire::test(ManageSubjects::class)
        ->callAction('create', [
            'code' => 'KIM',
            'name' => 'Kimia',
            'default_teacher_id' => $this->teacherBudi->id,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    $chemistry = Subject::query()->where('code', 'KIM')->first();
    expect($chemistry)->not->toBeNull();
    expect($chemistry->default_teacher_id)->toBe($this->teacherBudi->id);
    expect($chemistry->defaultTeacher->is($this->teacherBudi))->toBeTrue();

    // 2. Selecting subject on ManageTimetableSessions create modal auto-fills teacher_id
    Livewire::test(ManageTimetableSessions::class)
        ->mountAction('create')
        ->set('mountedActions.0.data.academic_year_id', $this->year2025->id)
        ->set('mountedActions.0.data.class_group_id', $this->class10A2025->id)
        ->set('mountedActions.0.data.subject_id', $chemistry->id)
        ->assertSet('mountedActions.0.data.teacher_id', $this->teacherBudi->id);

    // 3. Importing CSV with empty teacher_nip_or_name falls back to Subject default_teacher_id
    Storage::fake('local');
    $csvContent = "class_name,subject_code,teacher_nip_or_name,day_of_week,start_time,end_time,room\n"
        ."10-A,MTK,,1,07:30,09:00,Ruang 10A\n"
        ."10-A,FIS,,1,09:15,10:45,Lab Fisika\n";
    $csvFile = UploadedFile::fake()->createWithContent('import-test.csv', $csvContent);

    Livewire::test(ManageTimetableSessions::class)
        ->mountAction('import_timetable')
        ->set('mountedActions.0.data.academic_year_id', $this->year2025->id)
        ->set('mountedActions.0.data.file', $csvFile)
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $mathSession = TimetableSession::query()
        ->where('academic_year_id', $this->year2025->id)
        ->where('subject_id', $this->mathSubject->id)
        ->first();
    $physicsSession = TimetableSession::query()
        ->where('academic_year_id', $this->year2025->id)
        ->where('subject_id', $this->physicsSubject->id)
        ->first();

    expect($mathSession)->not->toBeNull();
    expect($mathSession->teacher_id)->toBe($this->teacherSari->id);
    expect($physicsSession)->not->toBeNull();
    expect($physicsSession->teacher_id)->toBeNull();
});

test('timetable index renders academic year groups tab and sessions tab with academic year filter', function () {
    $class10A2026 = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2026->id,
        'grade_id' => $this->grade10->id,
        'name' => '10-A',
    ]);

    $session2025 = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->mathSubject->id,
        'teacher_id' => $this->teacherSari->id,
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '09:00',
        'is_active' => true,
    ]);

    $session2026 = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2026->id,
        'class_group_id' => $class10A2026->id,
        'subject_id' => $this->physicsSubject->id,
        'teacher_id' => $this->teacherBudi->id,
        'day_of_week' => 2,
        'start_time' => '09:00',
        'end_time' => '10:30',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin);

    // Both default and ?view=sessions render action modals OUTSIDE hidden tabs so CreateAction/Excel modal work on both tabs
    $yearsHtml = $this->get('/admin/timetable-sessions?view=years')
        ->assertSuccessful()
        ->assertSee('2025/2026')
        ->assertSee('2026/2027')
        ->assertSee('filamentActionModals')
        ->getContent();

    $modalsPos = strpos($yearsHtml, 'wire:partial="action-modals"');
    $tabsPos = strpos($yearsHtml, 'fi-sc-tabs');
    expect($modalsPos)->not->toBeFalse();
    expect($tabsPos)->not->toBeFalse();
    expect($modalsPos)->toBeLessThan($tabsPos);

    $this->get('/admin/timetable-sessions?view=sessions')
        ->assertSuccessful()
        ->assertSee('filamentActionModals')
        ->assertSee("mountAction('create')", false);

    // Header action to jump straight into Excel spreadsheet for chosen Academic Year
    Livewire::test(ManageTimetableSessions::class)
        ->callAction('open_year_spreadsheet', [
            'academic_year_id' => $this->year2025->id,
        ])
        ->assertHasNoActionErrors()
        ->assertRedirect(TimetableSessionResource::getUrl('year-schedule', [
            'record' => $this->year2025,
            'mode' => 'edit',
        ]));

    // AcademicYearScheduleGroupsTable lists both academic years with year-scoped actions including add_session
    Livewire::test(AcademicYearScheduleGroupsTable::class)
        ->assertCanSeeTableRecords([$this->year2026, $this->year2025])
        ->assertTableActionExists('add_session')
        ->assertTableActionExists('view_schedule')
        ->assertTableActionExists('edit_schedule')
        ->assertTableActionExists('copy_schedule')
        ->callTableAction('add_session', $this->year2025, [
            'class_group_id' => $this->class10A2025->id,
            'subject_id' => $this->mathSubject->id,
            'teacher_id' => $this->teacherSari->id,
            'day_of_week' => 4,
            'start_time' => '10:00',
            'end_time' => '11:30',
            'room' => 'Ruang Excel',
            'is_active' => true,
        ])
        ->assertHasNoTableActionErrors();

    $this->assertDatabaseHas('timetable_sessions', [
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'day_of_week' => 4,
        'room' => 'Ruang Excel',
    ]);

    // Sessions tab supports filtering by academic_year_id and bulk copy to another year
    Livewire::test(ManageTimetableSessions::class)
        ->assertCanSeeTableRecords([$session2025, $session2026])
        ->filterTable('academic_year_id', (string) $this->year2025->id)
        ->assertCanSeeTableRecords([$session2025])
        ->assertCanNotSeeTableRecords([$session2026]);
});

test('copy service and bulk actions copy sessions across academic years, auto-create missing classes, skip duplicates, and enforce tenancy', function () {
    $session1 = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->mathSubject->id,
        'teacher_id' => $this->teacherSari->id,
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '09:00',
        'room' => 'Ruang 10A',
        'is_active' => true,
    ]);

    $inactiveSession = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->physicsSubject->id,
        'teacher_id' => $this->teacherBudi->id,
        'day_of_week' => 3,
        'start_time' => '10:00',
        'end_time' => '11:30',
        'is_active' => false,
    ]);

    $service = app(TimetableCopyService::class);

    // Cross-school copy must throw
    expect(fn () => $service->copyAcademicYearSchedule($this->year2025, $this->otherSchoolYear))
        ->toThrow(InvalidArgumentException::class);

    // Copy active schedule from 2025 -> 2026 (where 10-A doesn't exist yet)
    $result = $service->copyAcademicYearSchedule($this->year2025, $this->year2026, [
        'only_active' => true,
        'create_missing_classes' => true,
        'skip_existing' => true,
    ]);

    expect($result)->toBe([
        'copied' => 1,
        'skipped_duplicate' => 0,
        'skipped_missing_class' => 0,
        'classes_created' => 1,
    ]);

    $createdTargetClass = ClassGroup::query()
        ->where('academic_year_id', $this->year2026->id)
        ->where('name', '10-A')
        ->first();
    expect($createdTargetClass)->not->toBeNull();
    expect(TimetableSession::query()->where('academic_year_id', $this->year2026->id)->count())->toBe(1);

    // Running copy again skips duplicate
    $secondRun = $service->copyAcademicYearSchedule($this->year2025, $this->year2026);
    expect($secondRun['copied'])->toBe(0);
    expect($secondRun['skipped_duplicate'])->toBe(1);

    // Bulk action copy via UI for the inactive session works when selected explicitly
    $this->actingAs($this->admin);

    Livewire::test(ManageTimetableSessions::class)
        ->callTableBulkAction('copy_to_academic_year', [$inactiveSession], [
            'target_academic_year_id' => $this->year2026->id,
            'create_missing_classes' => true,
            'skip_existing' => true,
        ])
        ->assertHasNoTableActionErrors();

    expect(TimetableSession::query()->where('academic_year_id', $this->year2026->id)->count())->toBe(2);
    expect($session1->fresh()->academic_year_id)->toBe($this->year2025->id);
});

test('excel-like academic year timetable editor saves creates, updates, deletes, validates, and enforces roles and tenancy', function () {
    $existingSession = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->mathSubject->id,
        'teacher_id' => $this->teacherSari->id,
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '09:00',
        'room' => 'Ruang 10A',
        'is_active' => true,
    ]);

    $sessionToDelete = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->physicsSubject->id,
        'teacher_id' => $this->teacherBudi->id,
        'day_of_week' => 2,
        'start_time' => '08:00',
        'end_time' => '09:30',
        'is_active' => true,
    ]);

    // 1. Teacher only sees View mode and cannot save edits
    $this->actingAs($this->teacherUser);

    $this->get("/admin/timetable-sessions/years/{$this->year2025->id}?mode=edit")
        ->assertSuccessful()
        ->assertSee('2025/2026');

    Livewire::test(ManageAcademicYearTimetable::class, ['record' => $this->year2025->id])
        ->assertSet('mode', 'view')
        ->call('saveSchedule', [])
        ->assertForbidden();

    // 2. Admin cannot view another school's academic year (404 via tenant scope)
    $this->flushSession();
    $this->actingAs($this->admin);
    $this->get("/admin/timetable-sessions/years/{$this->otherSchoolYear->id}")
        ->assertNotFound();

    // 3. Admin validates invalid time order (end_time <= start_time) & edit page renders searchable sheetCombobox without structuredClone Proxy issues
    $this->get("/admin/timetable-sessions/years/{$this->year2025->id}?mode=edit")
        ->assertSuccessful()
        ->assertSee('sheetCombobox')
        ->assertSee('copy_from_year')
        ->assertSee('clonePlain')
        ->assertDontSee('structuredClone');

    $component = Livewire::test(ManageAcademicYearTimetable::class, [
        'record' => $this->year2025->id,
        'mode' => 'edit',
    ])
        ->assertSet('mode', 'edit')
        ->assertCount('rows', 2);

    // Fresh default teacher lookup updates dynamically when Subject default_teacher_id is updated
    $this->physicsSubject->update(['default_teacher_id' => $this->teacherBudi->id]);
    $component->call('getFreshSubjectDefaults')
        ->assertReturned(function (array $payload): bool {
            return ($payload['subjectDefaults'][(string) $this->mathSubject->id] ?? null) === (string) $this->teacherSari->id
                && ($payload['subjectDefaults'][(string) $this->physicsSubject->id] ?? null) === (string) $this->teacherBudi->id;
        });

    // Header actions on sheet: add_session_modal & copy_from_year
    $component->callAction('add_session_modal', [
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->mathSubject->id,
        'teacher_id' => $this->teacherSari->id,
        'day_of_week' => 5,
        'start_time' => '07:30',
        'end_time' => '09:00',
        'room' => 'Ruang Header',
        'is_active' => true,
    ])
        ->assertHasNoActionErrors()
        ->assertCount('rows', 3);

    $addedRow = collect($component->get('rows'))->firstWhere('room', 'Ruang Header');
    expect($addedRow)->not->toBeNull();

    // Remove the header-added row via spreadsheet state before testing validation & saveSchedule
    $component->callAction('copy_schedule', [
        'target_academic_year_id' => $this->year2026->id,
        'only_active' => true,
        'create_missing_classes' => true,
        'skip_existing' => true,
    ])->assertHasNoActionErrors();

    expect(TimetableSession::query()->where('academic_year_id', $this->year2026->id)->count())->toBe(3);

    // Test copy_from_year importing back into a new year sheet
    $year2027 = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2027/2028',
        'start_date' => '2027-07-01',
        'end_date' => '2028-06-30',
        'is_active' => false,
    ]);

    Livewire::test(ManageAcademicYearTimetable::class, [
        'record' => $year2027->id,
        'mode' => 'edit',
    ])
        ->callAction('copy_from_year', [
            'source_academic_year_id' => $this->year2025->id,
            'only_active' => true,
            'create_missing_classes' => true,
            'skip_existing' => true,
        ])
        ->assertHasNoActionErrors()
        ->assertCount('rows', 3)
        ->assertDispatched('timetable-rows-reloaded');

    $component->call('saveSchedule', [
        [
            'uid' => 'row-bad',
            'id' => $existingSession->id,
            'class_group_id' => (string) $this->class10A2025->id,
            'day_of_week' => '1',
            'start_time' => '10:00',
            'end_time' => '09:00',
            'subject_id' => (string) $this->mathSubject->id,
            'teacher_id' => (string) $this->teacherSari->id,
            'room' => 'Ruang 10A',
            'is_active' => true,
        ],
    ]);
    expect($component->get('validationErrors'))->not->toBeEmpty();

    // 4. Admin updates existing row, creates new row, and deletes removed row atomically
    $component->call('saveSchedule', [
        [
            'uid' => 'row-updated',
            'id' => $existingSession->id,
            'class_group_id' => (string) $this->class10A2025->id,
            'day_of_week' => '1',
            'start_time' => '07:45',
            'end_time' => '09:15',
            'subject_id' => (string) $this->mathSubject->id,
            'teacher_id' => (string) $this->teacherSari->id,
            'room' => 'Ruang 10A Baru',
            'is_active' => true,
        ],
        [
            'uid' => 'row-created',
            'id' => null,
            'class_group_id' => (string) $this->class10A2025->id,
            'day_of_week' => '3',
            'start_time' => '09:30',
            'end_time' => '11:00',
            'subject_id' => (string) $this->physicsSubject->id,
            'teacher_id' => (string) $this->teacherBudi->id,
            'room' => 'Lab Fisika',
            'is_active' => true,
        ],
    ]);

    expect($component->get('validationErrors'))->toBe([]);
    expect(substr($existingSession->fresh()->start_time, 0, 5))->toBe('07:45');
    expect($existingSession->fresh()->room)->toBe('Ruang 10A Baru');
    expect($sessionToDelete->fresh()->trashed())->toBeTrue();
    $this->assertDatabaseHas('timetable_sessions', [
        'academic_year_id' => $this->year2025->id,
        'class_group_id' => $this->class10A2025->id,
        'subject_id' => $this->physicsSubject->id,
        'day_of_week' => 3,
        'room' => 'Lab Fisika',
    ]);

    // 5. Deleting a session that already has SessionAttendance records is rejected gracefully
    $student = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->class10A2025->id,
        'type' => 'student',
        'identifier_number' => 'NIS-777',
        'name' => 'Siswa Test',
        'gender' => 'male',
        'status' => 'active',
    ]);

    SessionAttendance::create([
        'school_id' => $this->school->id,
        'timetable_session_id' => $existingSession->id,
        'person_id' => $student->id,
        'date' => '2025-07-14',
        'status' => 'present',
        'source' => 'teacher_mark',
    ]);

    $component->call('saveSchedule', []);
    expect($component->get('validationErrors'))->not->toBeEmpty();
    expect($existingSession->fresh()->trashed())->toBeFalse();
});
