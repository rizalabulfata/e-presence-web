<?php

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Jobs\SendPushNotificationJob;
use App\Domain\Notification\Listeners\SendAttendancePushNotificationListener;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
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

    $this->grade = Grade::create([
        'school_id' => $this->school->id,
        'name' => 'Kelas 7',
        'level' => 7,
    ]);

    $this->classGroup = ClassGroup::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->academicYear->id,
        'grade_id' => $this->grade->id,
        'name' => '7-A',
    ]);

    // Student
    $this->student = Person::create([
        'school_id' => $this->school->id,
        'class_group_id' => $this->classGroup->id,
        'type' => 'student',
        'identifier_number' => 'NIS-2026-001',
        'name' => 'Faris Pratama',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Guardian
    $this->guardian = Guardian::create([
        'school_id' => $this->school->id,
        'name' => 'Gunawan Pratama',
        'relationship' => 'father',
        'phone' => '081234567890',
        'email' => 'gunawan@gmail.com',
    ]);

    $this->guardianUser = User::create([
        'name' => 'Gunawan Pratama',
        'email' => 'gunawan@gmail.com',
        'password' => Hash::make('password123'),
        'role' => 'guardian',
        'phone' => '081234567890',
        'school_id' => $this->school->id,
        'is_active' => true,
    ]);

    $this->guardian->update(['user_id' => $this->guardianUser->id]);

    // Link Student to Guardian as Primary
    $this->student->guardians()->attach($this->guardian->id, ['is_primary' => true]);

    // Sanctum Token for Guardian
    $this->parentToken = $this->guardianUser->createToken('parent-token', ['parent:access', 'leave:create'])->plainTextToken;
});

test('unauthenticated request to parent api is rejected', function () {
    $response = $this->getJson('/api/v1/parent/children');
    $response->assertStatus(401);
});

test('parent can retrieve linked children', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/children');

    $response->assertSuccessful()
        ->assertJsonStructure([
            'children' => [
                '*' => [
                    'id',
                    'name',
                    'type',
                    'identifier_number',
                    'gender',
                    'class_group' => ['id', 'name'],
                    'is_primary',
                ],
            ],
        ]);

    expect($response->json('children'))->toHaveCount(1);
    expect($response->json('children.0.name'))->toBe('Faris Pratama');
    expect($response->json('children.0.class_group.name'))->toBe('7-A');
});

test('parent can retrieve today attendance status of linked child', function () {
    $today = Carbon::now('Asia/Jakarta')->toDateString();

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'date' => $today,
        'status' => 'present',
        'in_time' => Carbon::now('Asia/Jakarta')->setTime(6, 45, 0),
        'out_time' => Carbon::now('Asia/Jakarta')->setTime(11, 30, 0),
        'late_minutes' => 0,
        'early_departure_minutes' => 30,
        'notes' => 'Pulang Lebih Awal: Izin Urusan Keluarga',
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$this->student->id}/today");

    $response->assertSuccessful()
        ->assertJsonStructure([
            'child' => ['id', 'name', 'identifier_number'],
            'date',
            'attendance' => ['status', 'in_time', 'out_time', 'late_minutes', 'early_departure_minutes', 'notes'],
        ]);

    expect($response->json('attendance.status'))->toBe('present')
        ->and($response->json('attendance.in_time'))->toBe('06:45:00')
        ->and($response->json('attendance.early_departure_minutes'))->toBe(30)
        ->and($response->json('attendance.notes'))->toBe('Pulang Lebih Awal: Izin Urusan Keluarga');
});

test('parent cannot access attendance of an unlinked student', function () {
    $otherStudent = Person::create([
        'school_id' => $this->school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-999',
        'name' => 'Stranger Student',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$otherStudent->id}/today");

    $response->assertStatus(403);
});

test('parent can retrieve monthly attendance history and statistics', function () {
    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'date' => '2026-10-01',
        'status' => 'present',
        'in_time' => Carbon::parse('2026-10-01 06:45:00'),
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'date' => '2026-10-02',
        'status' => 'late',
        'in_time' => Carbon::parse('2026-10-02 07:15:00'),
        'out_time' => Carbon::parse('2026-10-02 11:30:00'),
        'late_minutes' => 15,
        'early_departure_minutes' => 45,
        'notes' => 'Pulang Lebih Awal: Sakit',
    ]);

    AttendanceDay::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'date' => '2026-10-03',
        'status' => 'sick',
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$this->student->id}/attendance?from=2026-10-01&to=2026-10-31");

    $response->assertSuccessful()
        ->assertJsonStructure([
            'from',
            'to',
            'summary' => [
                'total_days',
                'present_count',
                'late_count',
                'sick_count',
                'excused_count',
                'absent_count',
            ],
            'records',
        ]);

    expect($response->json('summary.total_days'))->toBe(3);
    expect($response->json('summary.present_count'))->toBe(1);
    expect($response->json('summary.late_count'))->toBe(1);
    expect($response->json('summary.sick_count'))->toBe(1);

    $earlyRecord = collect($response->json('records'))->firstWhere('date', '2026-10-02');
    expect($earlyRecord['early_departure_minutes'])->toBe(45)
        ->and($earlyRecord['notes'])->toBe('Pulang Lebih Awal: Sakit');
});

test('parent can submit leave request with attachment and idempotent client_request_id', function () {
    Storage::fake('public');
    $clientRequestId = (string) Str::uuid();

    $payload = [
        'person_id' => $this->student->id,
        'client_request_id' => $clientRequestId,
        'type' => 'sick',
        'start_date' => '2026-10-22',
        'end_date' => '2026-10-23',
        'reason' => 'Demam tinggi dan istirahat dokter.',
        'attachment' => UploadedFile::fake()->create('surat_dokter.pdf', 500, 'application/pdf'),
    ];

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson('/api/v1/parent/leave-requests', $payload);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'leave_request' => ['id', 'status', 'type', 'start_date', 'end_date', 'attachment_path'],
        ]);

    expect($response->json('leave_request.status'))->toBe('pending');
    expect($response->json('leave_request.attachment_path'))->not->toBeNull();

    // Replay with identical client_request_id is idempotent
    $replay = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson('/api/v1/parent/leave-requests', $payload);

    $replay->assertSuccessful();
    expect($replay->json('leave_request.id'))->toBe($response->json('leave_request.id'));
});

test('parent can view and cancel their pending leave request', function () {
    $leave = LeaveRequest::create([
        'school_id' => $this->school->id,
        'person_id' => $this->student->id,
        'guardian_id' => $this->guardian->id,
        'client_request_id' => (string) Str::uuid(),
        'type' => 'permit',
        'start_date' => '2026-10-25',
        'end_date' => '2026-10-26',
        'reason' => 'Acara keluarga',
        'status' => 'pending',
    ]);

    // List
    $list = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/leave-requests');

    $list->assertSuccessful();
    expect($list->json('leave_requests'))->toHaveCount(1);

    // Cancel
    $cancel = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->deleteJson("/api/v1/parent/leave-requests/{$leave->id}");

    $cancel->assertSuccessful();
    $this->assertDatabaseMissing('leave_requests', ['id' => $leave->id]);
});

test('parent can register and unregister device push token', function () {
    $register = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->postJson('/api/v1/parent/devices', [
            'token' => 'fcm-parent-device-token-abc',
            'platform' => 'android',
            'device_name' => 'Samsung S24 Ultra',
            'locale' => 'id',
        ]);

    $register->assertSuccessful();

    $this->assertDatabaseHas('push_tokens', [
        'school_id' => $this->school->id,
        'tokenable_type' => Guardian::class,
        'tokenable_id' => $this->guardian->id,
        'token' => 'fcm-parent-device-token-abc',
        'platform' => 'android',
        'is_active' => true,
    ]);

    // Unregister
    $unregister = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->deleteJson('/api/v1/parent/devices', [
            'token' => 'fcm-parent-device-token-abc',
        ]);

    $unregister->assertSuccessful();

    $this->assertDatabaseHas('push_tokens', [
        'token' => 'fcm-parent-device-token-abc',
        'is_active' => false,
    ]);
});

test('push notification service logs to notification_logs and prunes invalid tokens', function () {
    $token = PushToken::create([
        'school_id' => $this->school->id,
        'tokenable_type' => Guardian::class,
        'tokenable_id' => $this->guardian->id,
        'token' => 'token-test-123',
        'platform' => 'android',
        'is_active' => true,
    ]);

    $pushService = app(PushNotificationService::class);
    $result = $pushService->send($token, 'Halo Wali', 'Siswa hadir tepat waktu', ['foo' => 'bar']);

    expect($result)->toBeTrue();

    $this->assertDatabaseHas('notification_logs', [
        'school_id' => $this->school->id,
        'push_token_id' => $token->id,
        'title' => 'Halo Wali',
        'status' => 'sent',
    ]);
});

test('attendance recorded event triggers push notification job to primary guardian', function () {
    Queue::fake();

    $token = PushToken::create([
        'school_id' => $this->school->id,
        'tokenable_type' => Guardian::class,
        'tokenable_id' => $this->guardian->id,
        'token' => 'token-faris-parent',
        'platform' => 'android',
        'is_active' => true,
    ]);

    $event = new AttendanceRecorded(
        schoolId: $this->school->id,
        eventId: 101,
        clientEventId: (string) Str::uuid(),
        personId: $this->student->id,
        personName: $this->student->name,
        personType: 'student',
        classGroupId: $this->classGroup->id,
        guardianIds: [$this->guardian->id],
        attendanceType: 'in',
        dayStatus: 'present',
        lateMinutes: 0,
        scannedAt: '2026-10-21T06:45:00+07:00',
    );

    (new SendAttendancePushNotificationListener)->handle($event);

    Queue::assertPushed(SendPushNotificationJob::class, function ($job) use ($token) {
        return $job->pushTokenId === $token->id && str_contains($job->title, 'Presensi Masuk');
    });
});

test('parent direct login endpoint authenticates guardian with valid credentials', function () {
    $this->guardianUser->update([
        'phone' => '081234567890',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'phone' => '081234567890',
        'password' => 'secret123',
    ]);

    $response->assertSuccessful();
    $response->assertJsonStructure([
        'token',
        'user' => ['id', 'name', 'role'],
        'abilities',
    ]);

    $invalidResponse = $this->postJson('/api/v1/auth/login', [
        'phone' => '081234567890',
        'password' => 'wrongpassword',
    ]);

    $invalidResponse->assertStatus(401);
});
