<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMK Negeri 1',
        'code' => 'SMKN1',
        'timezone' => 'Asia/Jakarta',
    ]);

    app(CurrentSchool::class)->set($this->school->id);
});

test('guardian can request OTP and verify to receive sanctum token with parent abilities', function () {
    $guardian = Guardian::create([
        'name' => 'Pak Budi',
        'phone' => '081299998888',
        'relationship' => 'father',
    ]);

    // Request OTP
    $reqResponse = $this->postJson('/api/v1/auth/otp/request', [
        'phone' => '081299998888',
    ]);
    $reqResponse->assertSuccessful()
        ->assertJson(['message' => 'OTP sent successfully']);

    // Retrieve generated OTP from cache
    $cacheKey = 'otp:code:guardian-login:'.sha1('081299998888');
    $code = cache()->get($cacheKey);
    expect($code)->not->toBeNull();

    // Verify OTP
    $verifyResponse = $this->postJson('/api/v1/auth/otp/verify', [
        'phone' => '081299998888',
        'code' => $code,
    ]);

    $verifyResponse->assertSuccessful()
        ->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'role'],
            'abilities',
        ]);

    expect($verifyResponse->json('abilities'))->toContain('parent:access');
});

test('device auth service manages token lifecycle and middleware authorizes valid device', function () {
    $device = Device::create([
        'device_uuid' => 'DEV-KIOSK-01',
        'name' => 'Gate 1',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $service = app(DeviceAuthService::class);
    $issued = $service->issueToken($device);
    $rawToken = $issued['token'];

    // Valid device token accesses device endpoint
    $response = $this->withHeader('Authorization', 'Bearer '.$rawToken)
        ->getJson('/api/v1/device/status');

    $response->assertSuccessful()
        ->assertJson([
            'status' => 'authenticated',
            'device_uuid' => 'DEV-KIOSK-01',
        ]);

    // Revoke token
    $service->revokeToken($device);

    $rejectedResponse = $this->withHeader('Authorization', 'Bearer '.$rawToken)
        ->getJson('/api/v1/device/status');

    $rejectedResponse->assertStatus(401);
});

test('teacher scoping allows homeroom teacher to view own student but denies other classes', function () {
    $teacherUser = User::factory()->teacher()->create([
        'school_id' => $this->school->id,
    ]);

    $teacherPerson = Person::create([
        'user_id' => $teacherUser->id,
        'identifier_number' => 'NIP-001',
        'name' => 'Guru Wali',
        'type' => 'teacher',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $academicYear = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
    ]);

    $grade = Grade::create([
        'level' => 7,
        'name' => 'Kelas 7',
    ]);

    $myClass = ClassGroup::create([
        'academic_year_id' => $academicYear->id,
        'grade_id' => $grade->id,
        'name' => '7-A',
        'homeroom_teacher_id' => $teacherPerson->id,
    ]);

    $otherClass = ClassGroup::create([
        'academic_year_id' => $academicYear->id,
        'grade_id' => $grade->id,
        'name' => '7-B',
        'homeroom_teacher_id' => null,
    ]);

    $myStudent = Person::create([
        'class_group_id' => $myClass->id,
        'identifier_number' => 'NIS-001',
        'name' => 'Murid Saya',
        'type' => 'student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $otherStudent = Person::create([
        'class_group_id' => $otherClass->id,
        'identifier_number' => 'NIS-002',
        'name' => 'Murid Lain',
        'type' => 'student',
        'gender' => 'male',
        'status' => 'active',
    ]);

    expect(Gate::forUser($teacherUser)->allows('view', $myStudent))->toBeTrue();
    expect(Gate::forUser($teacherUser)->allows('view', $otherStudent))->toBeFalse();
});
