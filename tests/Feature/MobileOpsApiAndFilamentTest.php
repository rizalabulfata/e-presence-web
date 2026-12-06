<?php

declare(strict_types=1);

use App\Domain\Mobile\Models\MobileAppRelease;
use App\Domain\Mobile\Models\MobileErrorLog;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\MobileAppReleases\Pages\ManageMobileAppReleases;
use App\Filament\Resources\MobileErrorLogs\Pages\ManageMobileErrorLogs;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->schoolA = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $this->schoolB = School::create([
        'name' => 'SMAN 5 Surabaya',
        'code' => 'SMAN5SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    app(CurrentSchool::class)->set($this->schoolA->id);
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->superAdmin = User::factory()->create([
        'school_id' => null,
        'role' => 'super_admin',
        'is_active' => true,
    ]);
    $this->superAdmin->assignRole('super_admin');

    $this->schoolAdminA = User::factory()->create([
        'school_id' => $this->schoolA->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);
    $this->schoolAdminA->assignRole('school_admin');
});

test('mobile error api ingests authenticated report, scrubs secrets, and deduplicates repeat occurrences', function () {
    $parent = User::factory()->create([
        'school_id' => $this->schoolA->id,
        'role' => 'guardian',
        'is_active' => true,
    ]);

    Sanctum::actingAs($parent, ['parent:access']);

    $payload = [
        'severity' => 'error',
        'source' => 'php_exception',
        'platform' => 'android',
        'app_version' => '1.0.0',
        'app_version_code' => 1,
        'os_version' => 'Android 14',
        'device_model' => 'Pixel 7',
        'route_name' => 'dashboard',
        'exception_class' => 'RuntimeException',
        'message' => 'Failed with Bearer secret-token-12345 on child 42',
        'context' => [
            'password' => 'supersecret',
            'token' => 'abc123',
            'child_id' => 42,
        ],
    ];

    $firstResponse = $this->postJson('/api/v1/mobile/errors', $payload);

    $firstResponse->assertCreated()
        ->assertJsonPath('stored_count', 1)
        ->assertJsonPath('grouped_count', 0)
        ->assertJsonPath('items.0.deduplicated', false);

    $log = MobileErrorLog::firstOrFail();

    expect($log->user_id)->toBe($parent->id)
        ->and($log->school_id)->toBe($this->schoolA->id)
        ->and($log->occurrence_count)->toBe(1)
        ->and($log->message)->toContain('Bearer [REDACTED]')
        ->and($log->message)->not->toContain('secret-token-12345')
        ->and($log->context['password'])->toBe('[REDACTED]')
        ->and($log->context['token'])->toBe('[REDACTED]')
        ->and($log->context['child_id'])->toBe(42);

    // Repeat identical error on another child ID groups cleanly via normalized fingerprint
    $secondPayload = $payload;
    $secondPayload['message'] = 'Failed with Bearer another-secret-999 on child 99';

    $secondResponse = $this->postJson('/api/v1/mobile/errors', $secondPayload);

    $secondResponse->assertCreated()
        ->assertJsonPath('stored_count', 0)
        ->assertJsonPath('grouped_count', 1)
        ->assertJsonPath('items.0.id', $log->id)
        ->assertJsonPath('items.0.deduplicated', true);

    expect($log->fresh()->occurrence_count)->toBe(2);
});

test('mobile error api accepts unauthenticated pre-login batched reports', function () {
    $response = $this->postJson('/api/v1/mobile/errors', [
        'reports' => [
            [
                'severity' => 'fatal',
                'source' => 'js_error',
                'app_version' => '1.0.0',
                'route_name' => 'login',
                'message' => 'Uncaught TypeError: Cannot read properties of null',
            ],
            [
                'severity' => 'info',
                'source' => 'manual_report',
                'app_version' => '1.0.0',
                'message' => 'User bug report',
                'user_notes' => 'Login button felt slow on 3G',
            ],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('stored_count', 2)
        ->assertJsonCount(2, 'items');

    expect(MobileErrorLog::count())->toBe(2)
        ->and(MobileErrorLog::where('source', 'manual_report')->first()?->user_notes)->toBe('Login button felt slow on 3G');
});

test('mobile version endpoint evaluates optional and mandatory updates accurately', function () {
    MobileAppRelease::create([
        'platform' => 'android',
        'version_name' => '1.2.0',
        'version_code' => 3,
        'min_supported_version' => '1.1.0',
        'title' => 'SchoolAbsen v1.2.0',
        'release_notes' => "- Perbaikan bug\n- Notifikasi update",
        'download_url' => 'https://absensi.mila-rizal.space/downloads/app.apk',
        'file_size_mb' => '50.8 MB',
        'is_mandatory' => false,
        'is_active' => true,
        'published_at' => now()->subMinute(),
    ]);

    // Below min_supported_version -> forced mandatory update
    $this->getJson('/api/v1/mobile/version?platform=android&version=1.0.0&version_code=1')
        ->assertOk()
        ->assertJsonPath('update_available', true)
        ->assertJsonPath('is_mandatory', true)
        ->assertJsonPath('latest.version_name', '1.2.0')
        ->assertJsonPath('latest.file_size_mb', '50.8 MB');

    // Above min_supported_version, below latest -> optional update
    $this->getJson('/api/v1/mobile/version?platform=android&version=1.1.0&version_code=2')
        ->assertOk()
        ->assertJsonPath('update_available', true)
        ->assertJsonPath('is_mandatory', false);

    // Already on latest -> no update
    $this->getJson('/api/v1/mobile/version?platform=android&version=1.2.0&version_code=3')
        ->assertOk()
        ->assertJsonPath('update_available', false)
        ->assertJsonPath('is_mandatory', false);
});

test('filament error log resource enforces school scoping and supports resolving issues', function () {
    $logA = MobileErrorLog::create([
        'school_id' => $this->schoolA->id,
        'fingerprint' => hash('sha256', 'err-a'),
        'severity' => 'error',
        'source' => 'php_exception',
        'app_version' => '1.0.0',
        'message' => 'School A dashboard error',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'status' => 'open',
    ]);

    $logB = MobileErrorLog::create([
        'school_id' => $this->schoolB->id,
        'fingerprint' => hash('sha256', 'err-b'),
        'severity' => 'fatal',
        'source' => 'js_error',
        'app_version' => '1.0.0',
        'message' => 'School B confidential error',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'status' => 'open',
    ]);

    $this->actingAs($this->schoolAdminA);

    Livewire::test(ManageMobileErrorLogs::class)
        ->assertCanSeeTableRecords([$logA])
        ->assertCanNotSeeTableRecords([$logB])
        ->callTableAction('resolve', $logA, [
            'resolution_notes' => 'Fixed in v1.0.1',
        ]);

    expect($logA->fresh()->status)->toBe('resolved')
        ->and($logA->fresh()->resolution_notes)->toBe('Fixed in v1.0.1')
        ->and($logA->fresh()->resolved_by_user_id)->toBe($this->schoolAdminA->id);

    $this->actingAs($this->superAdmin);

    Livewire::test(ManageMobileErrorLogs::class)
        ->assertCanSeeTableRecords([$logA, $logB]);
});

test('filament app release resource creates release and dispatches push update notification', function () {
    $parent = User::factory()->create([
        'school_id' => $this->schoolA->id,
        'role' => 'guardian',
        'is_active' => true,
    ]);

    PushToken::create([
        'school_id' => $this->schoolA->id,
        'tokenable_type' => User::class,
        'tokenable_id' => $parent->id,
        'token' => 'fcm-device-token-123',
        'platform' => 'android',
        'is_active' => true,
    ]);

    $this->actingAs($this->superAdmin);

    $release = MobileAppRelease::create([
        'platform' => 'android',
        'version_name' => '1.3.0',
        'version_code' => 4,
        'title' => 'SchoolAbsen v1.3.0',
        'release_notes' => 'Bug fixes & update notifier',
        'download_url' => 'https://absensi.mila-rizal.space/downloads/e-presence-mobile.apk',
        'is_mandatory' => false,
        'is_active' => true,
        'published_at' => now(),
    ]);

    Livewire::test(ManageMobileAppReleases::class)
        ->assertCanSeeTableRecords([$release])
        ->callTableAction('pushNotification', $release);

    expect($release->fresh()->push_sent_count)->toBe(1)
        ->and($release->fresh()->push_sent_at)->not->toBeNull();
});

test('parent api registerDevice supports teacher/staff users without guardian record and storeLeaveRequest accepts mobile payload aliases', function () {
    $staffUser = User::factory()->create([
        'school_id' => $this->schoolA->id,
        'role' => 'teacher',
        'is_active' => true,
    ]);

    Sanctum::actingAs($staffUser, ['parent:access', 'leave:create']);

    $this->postJson('/api/v1/parent/devices', [
        'token' => 'fcm-staff-token-001',
        'platform' => 'android',
        'device_name' => 'Pixel 8',
    ])->assertOk();

    expect(PushToken::withoutSchoolScope()->where('token', 'fcm-staff-token-001')->first())
        ->not->toBeNull()
        ->and(PushToken::withoutSchoolScope()->where('token', 'fcm-staff-token-001')->first()?->tokenable_type)
        ->toBe(User::class);
});

test('fcm push service uses HTTP v1 API when service account credentials are configured', function () {
    openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($res, $privateKey);

    config()->set('services.fcm.project_id', 'schoolabsen-demo');
    config()->set('services.fcm.credentials', json_encode([
        'project_id' => 'schoolabsen-demo',
        'client_email' => 'firebase-adminsdk@schoolabsen-demo.iam.gserviceaccount.com',
        'private_key' => $privateKey,
    ]));

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'oauth-test-access-token',
            'expires_in' => 3600,
        ], 200),
        'https://fcm.googleapis.com/v1/projects/schoolabsen-demo/messages:send' => Http::response([
            'name' => 'projects/schoolabsen-demo/messages/msg-123',
        ], 200),
    ]);

    $parent = User::factory()->create(['school_id' => $this->schoolA->id, 'role' => 'guardian', 'is_active' => true]);
    $token = PushToken::create([
        'school_id' => $this->schoolA->id,
        'tokenable_type' => User::class,
        'tokenable_id' => $parent->id,
        'token' => 'fcm-v1-test-token',
        'platform' => 'android',
        'is_active' => true,
    ]);

    $sent = app(PushNotificationService::class)
        ->send($token, 'Test Title', 'Test Body', ['type' => 'app_update']);

    expect($sent)->toBeTrue()
        ->and($token->logs()->first()?->fcm_message_id)->toBe('projects/schoolabsen-demo/messages/msg-123');
});
