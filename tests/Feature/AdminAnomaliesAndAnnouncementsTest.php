<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Communication\Jobs\SendAnnouncementJob;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMP Negeri 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'rfid_pepper' => 'test-pepper-12345',
        'is_active' => true,
        'settings' => [
            'clock_drift_threshold_seconds' => 120,
        ],
    ]);

    $this->deviceA = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'GATE-A',
        'name' => 'Gerbang Utama',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $this->deviceB = Device::create([
        'school_id' => $this->school->id,
        'device_uuid' => 'GATE-B',
        'name' => 'Gerbang Belakang',
        'type' => 'kiosk',
        'status' => 'online',
    ]);

    $authService = app(DeviceAuthService::class);
    $this->tokenA = $authService->issueToken($this->deviceA)['token'];
    $this->tokenB = $authService->issueToken($this->deviceB)['token'];

    AcademicYear::create([
        'school_id' => $this->school->id,
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    Schedule::create([
        'school_id' => $this->school->id,
        'name' => 'Jadwal Pagi',
        'day_of_week' => 3, // Wednesday
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '13:00:00',
        'checkout_end' => '17:00:00',
        'is_active' => true,
    ]);

    $this->adminUser = User::create([
        'name' => 'Admin Sekolah',
        'email' => 'admin@smpn1sby.sch.id',
        'password' => Hash::make('secret'),
        'role' => 'school_admin',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);
});

test('anomaly detection logs clock drift anomaly when device timestamp drifts beyond threshold', function () {
    Carbon::setTestNow('2026-10-21 06:45:00');

    // Send a scan with 10 minutes (600s) drift into the past
    $driftedTimestamp = '2026-10-21T06:35:00+07:00';

    $response = $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => $driftedTimestamp,
                    'credential_hash' => 'random-hash',
                    'scan_mode' => 'entry',
                ],
            ],
        ]);

    $response->assertSuccessful();

    // Verify clock drift anomaly created
    $anomaly = Anomaly::where('type', 'clock_drift')->first();
    expect($anomaly)->not->toBeNull()
        ->and($anomaly->device_id)->toBe($this->deviceA->id)
        ->and($anomaly->severity)->toBe('high')
        ->and($anomaly->status)->toBe('pending');

    Carbon::setTestNow();
});

test('anomaly detection logs impossible travel anomaly when student scans across two different gates within 60 seconds', function () {
    Carbon::setTestNow(CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta'));

    $student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-TRAVEL',
        'name' => 'Siswa Multi Gerbang',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $cardHash = hash_hmac('sha256', 'CARD-TRAVEL-01', $this->school->rfid_pepper);
    Identifier::create([
        'school_id' => $this->school->id,
        'person_id' => $student->id,
        'type' => 'rfid_card',
        'credential_hash' => $cardHash,
        'status' => 'active',
    ]);

    // 1. First scan at Gate A at 06:45:00
    $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => '2026-10-21T06:45:00+07:00',
                    'credential_hash' => $cardHash,
                    'scan_mode' => 'entry',
                ],
            ],
        ])->assertSuccessful();

    // 2. Second scan at Gate B at 06:45:20 (20 seconds later - physically impossible)
    $this->withHeader('Authorization', 'Bearer '.$this->tokenB)
        ->postJson('/api/v1/scanner/events/batch', [
            'events' => [
                [
                    'event_uuid' => (string) Str::uuid(),
                    'device_timestamp' => '2026-10-21T06:45:20+07:00',
                    'credential_hash' => $cardHash,
                    'scan_mode' => 'entry',
                ],
            ],
        ])->assertSuccessful();

    // Verify impossible travel anomaly logged
    $anomaly = Anomaly::where('type', 'impossible_travel')->first();
    expect($anomaly)->not->toBeNull()
        ->and($anomaly->person_id)->toBe($student->id)
        ->and($anomaly->severity)->toBe('high')
        ->and($anomaly->details['seconds_difference'])->toBe(20);
    expect($anomaly)->not->toBeNull()
        ->and($anomaly->person_id)->toBe($student->id)
        ->and($anomaly->severity)->toBe('high')
        ->and($anomaly->details['seconds_difference'])->toBe(20);

    Carbon::setTestNow();
});

test('announcement fan-out job delivers notifications to target guardians', function () {
    // Create Guardian and student
    $student = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NISN-ANNOUNCEMENT',
        'name' => 'Ananda Pengumuman',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $guardianUser = User::create([
        'name' => 'Wali Murid',
        'email' => 'wali.pengumuman@example.com',
        'password' => Hash::make('password'),
        'role' => 'guardian',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $guardian = Guardian::create([
        'school_id' => $this->school->id,
        'user_id' => $guardianUser->id,
        'name' => 'Wali Murid',
        'relationship' => 'father',
        'phone' => '081234567890',
    ]);
    $guardian->persons()->attach($student->id);

    // Register active push token for guardian
    $pushToken = PushToken::create([
        'school_id' => $this->school->id,
        'tokenable_type' => Guardian::class,
        'tokenable_id' => $guardian->id,
        'token' => 'fcm-token-guardian-12345',
        'platform' => 'android',
        'is_active' => true,
    ]);

    // Create Announcement
    $announcement = Announcement::create([
        'school_id' => $this->school->id,
        'created_by_user_id' => $this->adminUser->id,
        'title' => 'Pemberitahuan Ujian Tengah Semester',
        'content' => 'Pelaksanaan UTS akan dimulai pada hari Senin pekan depan.',
        'target_type' => 'all',
        'status' => 'draft',
    ]);

    // Execute Job
    $job = new SendAnnouncementJob($announcement->id);
    $mockPush = $this->createMock(PushNotificationService::class);
    $mockPush->expects($this->once())
        ->method('send')
        ->with(
            $this->callback(fn ($token) => $token->id === $pushToken->id),
            $this->equalTo('Pemberitahuan Ujian Tengah Semester'),
            $this->stringContains('Pelaksanaan UTS'),
            $this->anything()
        )
        ->willReturn(true);

    $job->handle($mockPush);

    $announcement->refresh();
    expect($announcement->status)->toBe('sent')
        ->and($announcement->sent_count)->toBe(1)
        ->and($announcement->failed_count)->toBe(0)
        ->and($announcement->published_at)->not->toBeNull();
});
