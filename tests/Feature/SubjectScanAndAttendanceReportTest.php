<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\DTOs\AttendanceEvaluationResult;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Services\AttendanceDayProjector;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\AttendanceReport;
use App\Filament\Pages\CardsReport;
use App\Filament\Pages\ClassroomScannerTheme;
use App\Filament\Pages\StaffAttendanceReport;
use App\Filament\Pages\StudentAttendanceReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Teladan',
        'code' => 'SMPTLD',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->academicYear = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $this->grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 8',
        'level' => 8,
    ]);

    $this->classGroupA = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '8-A',
    ]);

    $this->classGroupB = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '8-B',
    ]);

    // Primary Teacher
    $this->primaryTeacherUser = User::create([
        'name' => 'Bu Guru Maya',
        'email' => 'maya@smptld.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'teacher',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->primaryTeacherPerson = Person::create([
        'school_id' => $this->school->id,
        'user_id' => $this->primaryTeacherUser->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-001',
        'name' => 'Bu Guru Maya',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // Substitute Teacher
    $this->substituteTeacherUser = User::create([
        'name' => 'Pak Guru Joko',
        'email' => 'joko@smptld.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'teacher',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->substituteTeacherPerson = Person::create([
        'school_id' => $this->school->id,
        'user_id' => $this->substituteTeacherUser->id,
        'type' => 'teacher',
        'identifier_number' => 'NIP-002',
        'name' => 'Pak Guru Joko',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Students
    $this->studentA = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroupA->id,
        'type' => 'student',
        'identifier_number' => 'NIS-801',
        'name' => 'Doni',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $hasher = app(IdentifierHasher::class);
    $cardUid = 'E28011223344';
    $hash = $hasher->hash($cardUid);

    Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $this->studentA->id,
        'type' => 'rfid_card',
        'raw_preview' => '****3344',
        'credential_hash' => $hash,
        'status' => 'active',
    ]);

    $this->studentB = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroupB->id,
        'type' => 'student',
        'identifier_number' => 'NIS-802',
        'name' => 'Eka',
        'gender' => 'female',
        'status' => 'active',
    ]);
});

test('Requirement 1: each subject has an auto-generated unique id with format abc-def-ghj', function () {
    $subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'MTK',
        'name' => 'Matematika',
        'is_active' => true,
    ]);

    expect($subject->unique_code)->not->toBeNull()
        ->and(preg_match('/^[a-z]{3}-[a-z]{3}-[a-z]{3}$/', $subject->unique_code))->toBe(1);
});

test('Requirement 2 & 3 & 4: subject scanning page, primary teacher access and substitute teacher workflow', function () {
    $subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'BIO',
        'name' => 'Biologi',
        'is_active' => true,
    ]);

    $session = TimetableSession::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'class_group_id' => $this->classGroupA->id,
        'subject_id' => $subject->id,
        'teacher_id' => $this->primaryTeacherPerson->id,
        'day_of_week' => now()->dayOfWeekIso,
        'start_time' => '07:00:00',
        'end_time' => '08:30:00',
        'is_active' => true,
    ]);

    // 1. Unauthenticated user is redirected to login
    $guestResponse = $this->get("/scan/{$subject->unique_code}");
    $guestResponse->assertRedirect(route('filament.admin.auth.login'));

    // 2. Primary teacher visits the page
    $this->actingAs($this->primaryTeacherUser);
    $response = $this->get("/scan/{$subject->unique_code}");
    $response->assertSuccessful();
    $response->assertSee('Presensi Kelas: Biologi');
    $response->assertSee('Buka Presensi Kelas (Sebagai Guru Pengampu)');

    // 3. Primary teacher opens the session
    $openResponse = $this->post("/scan/{$subject->unique_code}/toggle", [
        'session_id' => $session->id,
        'action' => 'open',
    ]);
    $openResponse->assertRedirect();
    expect(session("session_opened_{$session->id}"))->toBeTrue();
    expect(session("session_substitute_{$session->id}"))->toBeFalse();

    // 4. Substitute teacher attempts to open directly with 'open' (must be blocked)
    $this->actingAs($this->substituteTeacherUser);
    session()->forget("session_opened_{$session->id}");

    $blockResponse = $this->post("/scan/{$subject->unique_code}/toggle", [
        'session_id' => $session->id,
        'action' => 'open',
    ]);
    expect(session('error'))->toContain('Hanya guru pengampu resmi');

    // 5. Substitute teacher opens with 'open_substitute'
    $subResponse = $this->post("/scan/{$subject->unique_code}/toggle", [
        'session_id' => $session->id,
        'action' => 'open_substitute',
    ]);
    $subResponse->assertRedirect();
    expect(session("session_opened_{$session->id}"))->toBeTrue();
    expect(session("session_substitute_{$session->id}"))->toBeTrue();

    // 6. Tapping card for student in class records attendance with substitute teacher
    $tapResponse = $this->postJson("/scan/{$subject->unique_code}/tap", [
        'session_id' => $session->id,
        'card_uid' => 'E28011223344',
    ]);

    $tapResponse->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('person.name', 'Doni')
        ->assertJsonPath('person.is_substitute', true);

    $this->assertDatabaseHas('session_attendances', [
        'timetable_session_id' => $session->id,
        'person_id' => $this->studentA->id,
        'substitute_teacher_id' => $this->substituteTeacherPerson->id,
        'marked_by_user_id' => $this->substituteTeacherUser->id,
        'source' => 'subject_scan',
    ]);

    // 7. Student from another class tapping is rejected
    $wrongTapResponse = $this->postJson("/scan/{$subject->unique_code}/tap", [
        'session_id' => $session->id,
        'card_uid' => 'NIS-802', // studentB is in 8-B
    ]);
    $wrongTapResponse->assertStatus(422)
        ->assertJsonPath('status', 'wrong_class');
});

test('Requirement 5 & 6: early checkout records early departure minutes and notes in attendance days', function () {
    $device = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => (string) Str::uuid(),
        'name' => 'Gate Scanner Pos 1',
        'status' => 'online',
    ]);

    $event = AttendanceEvent::create([
        'school_id' => $this->school->id,
        'device_id' => $device->id,
        'person_id' => $this->studentA->id,
        'client_event_id' => (string) Str::uuid(),
        'credential_hash' => 'hash_test',
        'scanned_at' => CarbonImmutable::parse('2026-11-22 11:30:00'),
        'received_at' => CarbonImmutable::parse('2026-11-22 11:30:00'),
        'status' => 'accepted',
        'source' => 'kiosk',
        'raw_payload' => [
            'operator_notes' => 'Pulang Lebih Awal: Sakit / Pulang via UKS - Demam tinggi',
        ],
    ]);

    $evaluation = AttendanceEvaluationResult::checkOut('present', 90);

    $projector = app(AttendanceDayProjector::class);
    $day = $projector->projectEvent($event, $this->studentA, $evaluation);

    expect($day->early_departure_minutes)->toBe(90)
        ->and($day->notes)->toBe('Pulang Lebih Awal: Sakit / Pulang via UKS - Demam tinggi');
});

test('Requirement 7: student and staff attendance reports are cleanly separated in filament', function () {
    (new RoleCatalogueSeeder)->run($this->school->id);

    $superAdmin = User::create([
        'name' => 'Super Administrator',
        'email' => 'superadmin@smptld.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'super_admin',
        'school_id' => null,
        'is_active' => true,
    ]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin);

    // Student Attendance Report
    Livewire::test(StudentAttendanceReport::class)
        ->assertSuccessful()
        ->assertSee('Laporan Presensi Siswa')
        ->assertSee('Filter Kelas / Rombel')
        ->assertSee('Rekap Per Kelas');

    // Staff Attendance Report
    Livewire::test(StaffAttendanceReport::class)
        ->assertSuccessful()
        ->assertSee('Laporan Presensi Guru & Staf')
        ->assertSee('Kategori Pegawai')
        ->assertDontSee('Rekap Per Kelas');
});

test('Classroom scanner theme can be customized separately from gate scanner theme', function () {
    (new RoleCatalogueSeeder)->run($this->school->id);

    $superAdmin = User::create([
        'name' => 'Super Administrator 2',
        'email' => 'superadmin2@smptld.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'super_admin',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin);

    // Default themes
    expect($this->school->fresh()->getScannerTheme())->toBe('playful')
        ->and($this->school->fresh()->getClassroomScannerTheme())->toBe('playful');

    // Customize classroom scanner theme via Filament page
    Livewire::test(ClassroomScannerTheme::class)
        ->assertSuccessful()
        ->assertSee('Tema Scanner Kelas')
        ->call('selectTheme', 'modern_dark')
        ->call('save');

    // Verify classroom theme changed to modern_dark while gate scanner theme remains playful
    expect($this->school->fresh()->getClassroomScannerTheme())->toBe('modern_dark')
        ->and($this->school->fresh()->getScannerTheme())->toBe('playful');

    // Subject scan view renders with the active classroom theme
    $subject = Subject::create([
        'school_id' => $this->school->id,
        'code' => 'KIM',
        'name' => 'Kimia',
        'is_active' => true,
    ]);

    $this->actingAs($this->primaryTeacherUser);
    $response = $this->get("/scan/{$subject->unique_code}");
    $response->assertSuccessful();
    $response->assertSee('data-theme="modern_dark"', false);
});

test('all report pages render mobile filter modal and trigger cleanly', function () {
    (new RoleCatalogueSeeder)->run($this->school->id);

    $superAdmin = User::create([
        'name' => 'Report Modal Admin',
        'email' => 'reportmodal@smptld.sch.id',
        'password' => Hash::make('password123'),
        'role' => 'super_admin',
        'school_id' => null,
        'locale' => 'id',
        'is_active' => true,
    ]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin);

    foreach ([
        StudentAttendanceReport::class,
        StaffAttendanceReport::class,
        CardsReport::class,
        AttendanceReport::class,
    ] as $pageClass) {
        Livewire::test($pageClass)
            ->assertSuccessful()
            ->assertSee('mobile-filters-modal')
            ->assertSee(__('attendance.reports.filters.modal_heading', [], 'id'))
            ->assertSee(__('attendance.reports.filters.modal_done', [], 'id'));
    }
});
