<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\Grade;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\SchoolSettings;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
        'settings' => [
            'debounce_minutes' => 5,
            'checkin_cutoff' => '11:00',
            'checkout_cutoff' => '19:00',
            'late_grace_period_minutes' => 0,
            'clock_drift_threshold_seconds' => 120,
        ],
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->adminUser = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->adminUser->assignRole('school_admin');
});

test('unauthenticated users are redirected to login', function () {
    $response = $this->get('/admin');
    $response->assertRedirect('/admin/login');
});

test('inactive admin cannot access filament panel', function () {
    $inactive = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => false,
    ]);

    $response = $this->actingAs($inactive)->get('/admin');
    $response->assertForbidden();
});

test('authenticated school admin can view core admin resources', function () {
    $this->actingAs($this->adminUser);

    $this->get('/admin')->assertSuccessful();
    $this->get('/admin/school-settings')->assertSuccessful();
    $this->get('/admin/academic-years')->assertSuccessful();
    $this->get('/admin/grades')->assertSuccessful();
    $this->get('/admin/class-groups')->assertSuccessful();
    $this->get('/admin/students')->assertSuccessful();
    $this->get('/admin/teachers')->assertSuccessful();
    $this->get('/admin/guardians')->assertSuccessful();
});

test('school admin can update school settings via SchoolSettings page', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(SchoolSettings::class)
        ->assertFormSet([
            'name' => 'SMPN 1 Surabaya',
            'code' => 'SMPN1SBY',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'debounce_minutes' => 5,
            'checkin_cutoff' => '11:00:00',
            'checkout_cutoff' => '19:00:00',
        ])
        ->fillForm([
            'name' => 'SMP Negeri 1 Surabaya Updated',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'debounce_minutes' => 10,
            'checkin_cutoff' => '10:30',
            'checkout_cutoff' => '18:00',
            'late_grace_period_minutes' => 15,
            'clock_drift_threshold_seconds' => 90,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->school->refresh();
    expect($this->school->name)->toBe('SMP Negeri 1 Surabaya Updated');
    expect($this->school->settings['debounce_minutes'])->toBe(10);
    expect($this->school->settings['checkin_cutoff'])->toBe('10:30:00');
    expect($this->school->settings['late_grace_period_minutes'])->toBe(15);
    expect($this->school->settings['clock_drift_threshold_seconds'])->toBe(90);
});

test('school admin can save daily schedules with various time formats without error', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(SchoolSettings::class)
        ->fillForm([
            'name' => 'SMP Negeri 1 Surabaya',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'daily_schedules' => [
                [
                    'day_of_week' => 1,
                    'day_name' => 'Senin',
                    'is_active' => true,
                    'checkin_start' => '06:00:00',
                    'checkin_cutoff' => '07:00:00',
                    'checkin_end' => '08:00:00',
                    'checkout_start' => '14:00:00',
                    'checkout_end' => '17:00:00',
                ],
                [
                    'day_of_week' => 2,
                    'day_name' => 'Selasa',
                    'is_active' => true,
                    'checkin_start' => '06:00',
                    'checkin_cutoff' => '07:00',
                    'checkin_end' => '08:00',
                    'checkout_start' => '14:00',
                    'checkout_end' => '17:00',
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $mondaySchedule = Schedule::withoutSchoolScope()
        ->where('school_id', $this->school->id)
        ->where('day_of_week', 1)
        ->first();

    expect($mondaySchedule)->not->toBeNull();
    expect($mondaySchedule->checkin_start)->toBe('06:00:00');
    expect($mondaySchedule->checkin_cutoff)->toBe('07:00:00');
    expect($mondaySchedule->checkout_start)->toBe('14:00:00');

    $tuesdaySchedule = Schedule::withoutSchoolScope()
        ->where('school_id', $this->school->id)
        ->where('day_of_week', 2)
        ->first();

    expect($tuesdaySchedule)->not->toBeNull();
    expect($tuesdaySchedule->checkin_start)->toBe('06:00:00');
    expect($tuesdaySchedule->checkin_cutoff)->toBe('07:00:00');
});

test('admin sees only own school records across resources', function () {
    $school2 = School::create([
        'name' => 'SMPN 2 Surabaya',
        'code' => 'SMPN2SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $grade1 = Grade::create(['school_id' => $this->school->id, 'name' => 'Kelas 7 (Sekolah 1)', 'level' => 7]);
    $grade2 = Grade::create(['school_id' => $school2->id, 'name' => 'Kelas 7 (Sekolah 2)', 'level' => 7]);

    $year1 = AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027 S1',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);
    $year2 = AcademicYear::create([
        'school_id' => $school2->id,
        'name' => '2026/2027 S2',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $student1 = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-001',
        'name' => 'Budi Santoso S1',
        'gender' => 'male',
        'status' => 'active',
    ]);
    $student2 = Person::create([
        'school_id' => $school2->id,
        'type' => 'student',
        'identifier_number' => 'NIS-002',
        'name' => 'Dewi Lestari S2',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->actingAs($this->adminUser);

    $gradesResponse = $this->get('/admin/grades');
    $gradesResponse->assertSee('Kelas 7 (Sekolah 1)');
    $gradesResponse->assertDontSee('Kelas 7 (Sekolah 2)');

    $yearsResponse = $this->get('/admin/academic-years');
    $yearsResponse->assertSee('2026/2027 S1');
    $yearsResponse->assertDontSee('2026/2027 S2');

    $studentsResponse = $this->get('/admin/students');
    $studentsResponse->assertSee('Budi Santoso S1');
    $studentsResponse->assertDontSee('Dewi Lestari S2');
});
