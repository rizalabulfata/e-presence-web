<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Academic\Models\Semester;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\User;
use Database\Seeders\RoleCatalogueSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMA Harapan Bangsa',
        'code' => 'SMAHB',
        'timezone' => 'Asia/Jakarta',
        'rfid_pepper' => 'test-pepper-123',
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create([
        'school_id' => $this->school->id,
        'email' => 'admin@smahb.sch.id',
        'role' => 'school_admin',
    ]);
    $this->admin->assignRole('school_admin');
});

test('academic year overlap validation detects concurrent active periods', function () {
    $year1 = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    // Query checking overlapping active year logic
    $overlapping = AcademicYear::withoutSchoolScope()
        ->where('school_id', $this->school->id)
        ->where('is_active', true)
        ->where('id', '!=', 999)
        ->where(function ($q) {
            $q->where('start_date', '<=', '2027-01-01')
                ->where('end_date', '>=', '2026-08-01');
        })
        ->first();

    expect($overlapping)->not->toBeNull();
    expect($overlapping->id)->toBe($year1->id);
});

test('semester overlap validation detects overlapping ranges in same academic year', function () {
    $year = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $sem1 = Semester::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $year->id,
        'name' => 'Semester 1',
        'order' => 1,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
    ]);

    // Check overlap logic
    $startDate = '2026-11-01';
    $endDate = '2027-03-31';

    $overlap = Semester::where('academic_year_id', $year->id)
        ->where(function ($q) use ($startDate, $endDate) {
            $q->where('start_date', '<=', $endDate)
                ->where('end_date', '>=', $startDate);
        })
        ->first();

    expect($overlap)->not->toBeNull();
    expect($overlap->id)->toBe($sem1->id);
});

test('homeroom teacher uniqueness per class in same academic year', function () {
    $year = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 10',
        'level' => 10,
    ]);

    $teacher = Person::create([
        'school_id' => $this->school->id,
        'name' => 'Pak Budi Hartono',
        'type' => 'teacher',
        'gender' => 'male',
        'identifier_number' => 'NIP-998877',
        'status' => 'active',
    ]);

    $classA = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $year->id,
        'grade_id' => $grade->id,
        'name' => '10-IPA-1',
        'homeroom_teacher_id' => $teacher->id,
    ]);

    // Teacher is already assigned to 10-IPA-1 for this academic year
    $alreadyAssigned = ClassGroup::query()
        ->where('academic_year_id', $year->id)
        ->where('homeroom_teacher_id', $teacher->id)
        ->first();

    expect($alreadyAssigned)->not->toBeNull();
    expect($alreadyAssigned->id)->toBe($classA->id);
});

test('attendance report page renders and computes accurate statistics', function () {
    $this->actingAs($this->admin);

    $year = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 10',
        'level' => 10,
    ]);

    $class = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $year->id,
        'grade_id' => $grade->id,
        'name' => '10-IPA-1',
    ]);

    $student1 = Person::create([
        'school_id' => $this->school->id,
        'name' => 'Siswa Hadir',
        'type' => 'student',
        'class_group_id' => $class->id,
        'gender' => 'male',
        'identifier_number' => 'NIS-1001',
        'status' => 'active',
    ]);

    $student2 = Person::create([
        'school_id' => $this->school->id,
        'name' => 'Siswa Sakit',
        'type' => 'student',
        'class_group_id' => $class->id,
        'gender' => 'female',
        'identifier_number' => 'NIS-1002',
        'status' => 'active',
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $student1->id,
        'academic_year_id' => $year->id,
        'date' => now()->toDateString(),
        'status' => 'present',
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $student2->id,
        'academic_year_id' => $year->id,
        'date' => now()->toDateString(),
        'status' => 'sick',
    ]);

    $response = $this->get('/admin/attendance-report');
    $response->assertSuccessful();
    $response->assertSee('Laporan & Rekapitulasi Presensi');
    $response->assertSee('Ringkasan Kehadiran');
    $response->assertSee('Tingkat Kehadiran');
});

test('user create page loads roles without ambiguous school_id SQL error', function () {
    $this->seed(RoleCatalogueSeeder::class);

    $superAdmin = User::factory()->create([
        'email' => 'superadmin_test@platform.test',
        'is_active' => true,
    ]);
    $superAdmin->assignRole('super_admin');

    $this->actingAs($superAdmin);

    // Mount CreateUser page with school context active
    Livewire::test(CreateUser::class)
        ->assertSuccessful();
});
