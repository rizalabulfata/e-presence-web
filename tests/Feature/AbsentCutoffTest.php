<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 1 Surabaya',
        'code' => 'SMPN1SBY',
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

    // Student 1: Present (already scanned)
    $this->studentPresent = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-001',
        'name' => 'Siti Present',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // Student 2: On approved sick leave
    $this->studentSick = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-002',
        'name' => 'Budi Sick',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Student 3: On approved permission leave
    $this->studentExcused = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-003',
        'name' => 'Dewi Excused',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // Student 4: No scan, no leave (should be marked absent)
    $this->studentAbsent = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-004',
        'name' => 'Joko Absent',
        'gender' => 'male',
        'status' => 'active',
    ]);
});

test('absent cutoff marks unrecorded students as absent, respects approved sick and permission leave, and preserves existing scans', function () {
    $evalDate = '2026-10-21'; // Wednesday

    // Pre-record student 1 as present
    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->studentPresent->id,
        'academic_year_id' => $this->academicYear->id,
        'date' => $evalDate,
        'status' => 'present',
        'in_time' => '2026-10-21 06:45:00',
        'late_minutes' => 0,
        'early_departure_minutes' => 0,
        'is_manual_override' => false,
    ]);

    // Pre-create approved sick leave for student 2
    LeaveRequest::create([
        'school_id' => $this->school->id,
        'person_id' => $this->studentSick->id,
        'client_request_id' => (string) Str::uuid(),
        'type' => 'sick',
        'start_date' => '2026-10-20',
        'end_date' => '2026-10-22',
        'reason' => 'Demam tinggi',
        'status' => 'approved',
    ]);

    // Pre-create approved permission leave for student 3
    LeaveRequest::create([
        'school_id' => $this->school->id,
        'person_id' => $this->studentExcused->id,
        'client_request_id' => (string) Str::uuid(),
        'type' => 'excused',
        'start_date' => '2026-10-21',
        'end_date' => '2026-10-21',
        'reason' => 'Lomba matematika tingkat kota',
        'status' => 'approved',
    ]);

    // Run the cutoff command for this school and date
    $exitCode = Artisan::call('attendance:absent-cutoff', [
        '--school' => $this->school->id,
        '--date' => $evalDate,
    ]);

    expect($exitCode)->toBe(0);

    // Verify Student 1 remained 'present'
    $record1 = AttendanceDay::where('person_id', $this->studentPresent->id)->whereDate('date', $evalDate)->first();
    expect($record1)->not->toBeNull()
        ->and($record1->status)->toBe('present');

    // Verify Student 2 was recorded as 'sick'
    $record2 = AttendanceDay::where('person_id', $this->studentSick->id)->whereDate('date', $evalDate)->first();
    expect($record2)->not->toBeNull()
        ->and($record2->status)->toBe('sick')
        ->and($record2->notes)->toContain('sick');

    // Verify Student 3 was recorded as 'excused'
    $record3 = AttendanceDay::where('person_id', $this->studentExcused->id)->whereDate('date', $evalDate)->first();
    expect($record3)->not->toBeNull()
        ->and($record3->status)->toBe('excused')
        ->and($record3->notes)->toContain('excused');

    // Verify Student 4 was recorded as 'absent'
    $record4 = AttendanceDay::where('person_id', $this->studentAbsent->id)->whereDate('date', $evalDate)->first();
    expect($record4)->not->toBeNull()
        ->and($record4->status)->toBe('absent')
        ->and($record4->notes)->toContain('absent');
});

test('absent cutoff skips holidays and non-school days defined in academic calendar', function () {
    $holidayDate = '2026-10-21';

    // Register a holiday in CalendarDay
    CalendarDay::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'date' => $holidayDate,
        'type' => 'holiday',
        'description' => 'Hari Libur Nasional',
        'is_school_day' => false,
    ]);

    $exitCode = Artisan::call('attendance:absent-cutoff', [
        '--school' => $this->school->id,
        '--date' => $holidayDate,
    ]);

    expect($exitCode)->toBe(0);

    // No attendance records should be created on holiday
    expect(AttendanceDay::where('school_id', $this->school->id)->where('date', $holidayDate)->count())->toBe(0);
});

test('absent cutoff skips weekend days by default unless is_school_day override is present', function () {
    $weekendDate = '2026-10-25'; // Sunday

    $exitCode = Artisan::call('attendance:absent-cutoff', [
        '--school' => $this->school->id,
        '--date' => $weekendDate,
    ]);

    expect($exitCode)->toBe(0);

    expect(AttendanceDay::where('school_id', $this->school->id)->where('date', $weekendDate)->count())->toBe(0);
});
