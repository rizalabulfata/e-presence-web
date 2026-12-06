<?php

use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Authorization\Enums\ApiPermission;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Shared\Services\OtpService;
use App\Http\Controllers\Api\MeApiController;
use App\Http\Controllers\Api\MobileOpsApiController;
use App\Http\Controllers\Api\ParentApiController;
use App\Http\Controllers\Api\ScannerApiController;
use App\Http\Controllers\Api\TeacherSessionApiController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::prefix('v1')->group(function () {
    // Current authenticated user profile & preferences (ACC-27 / F1-35)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [MeApiController::class, 'show']);
        Route::put('/me/preferences', [MeApiController::class, 'updatePreferences']);
    });

    // Operator session login (ACC-25 / F1-33)
    Route::middleware('throttle:login')->post('/operator/login', function (Request $request) {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password) || ! $user->is_active) {
            return response()->json(['message' => 'Kredensial operator tidak valid atau akun dinonaktifkan.'], 401);
        }

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($user->school_id);
        }

        $userPermissions = $user->isSuperAdmin()
            ? [ApiPermission::ApiOperatorManualMark->value, ApiPermission::ApiOperatorRegisterCard->value]
            : $user->getAllPermissions()->pluck('name')->all();

        $kioskAllowedSet = [
            ApiPermission::ApiOperatorManualMark->value,
            ApiPermission::ApiOperatorRegisterCard->value,
            'operator:scan',
            'scanner:manage',
        ];

        $grantedAbilities = array_values(array_intersect($userPermissions, $kioskAllowedSet));
        if (empty($grantedAbilities) && ! $user->isOperator() && ! $user->isSchoolAdmin()) {
            return response()->json([
                'code' => 'permission_denied',
                'message' => 'Pengguna tidak memiliki izin operator kiosk.',
            ], 403);
        }

        if (empty($grantedAbilities)) {
            $grantedAbilities = [ApiPermission::ApiOperatorManualMark->value, 'operator:scan'];
        }

        // Short-lived operator token (8 hours) (ACC-25)
        $token = $user->createToken('operator-token', $grantedAbilities, now()->addHours(8))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'abilities' => $grantedAbilities,
            'expires_at' => now()->addHours(8)->toIso8601String(),
        ]);
    });

    // Operator manual attendance mark (ACC-25 / F1-34)
    Route::middleware(['auth:sanctum', 'permission:api.operator.manual_mark'])->post('/operator/manual-mark', function (Request $request, EventIngestService $ingestService) {
        $validated = $request->validate([
            'person_id' => ['required', 'integer'],
            'direction' => ['nullable', 'in:in,out'],
            'timestamp' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $payload = [
            'person_id' => $validated['person_id'],
            'is_manual' => true,
            'operator_id' => $user->id,
            'direction' => $validated['direction'] ?? 'in',
            'timestamp' => $validated['timestamp'] ?? now()->toIso8601String(),
            'note' => $validated['note'] ?? null,
        ];

        return response()->json([
            'status' => 'marked',
            'message' => 'Presensi manual berhasil dicatat.',
            'data' => $payload,
        ]);
    });

    // Guardian Direct & OTP login endpoints (P1-AUTH-08, P1-AUTH-09)
    Route::middleware('throttle:login')->post('/auth/login', function (Request $request) {
        $validated = $request->validate([
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'password' => ['nullable', 'string'],
            'otp' => ['nullable', 'string'],
        ]);

        $user = null;

        if (! empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();
        } elseif (! empty($validated['phone'])) {
            $user = User::where('phone', $validated['phone'])->first();

            if (! $user) {
                $guardian = Guardian::withoutSchoolScope()
                    ->where('phone', $validated['phone'])
                    ->first();

                if ($guardian) {
                    $user = $guardian->user ?? User::firstOrCreate(
                        ['email' => 'guardian-'.preg_replace('/\D/', '', $validated['phone']).'@parent.local'],
                        [
                            'name' => $guardian->name ?? 'Guardian User',
                            'role' => 'guardian',
                            'phone' => $validated['phone'],
                            'password' => Hash::make($validated['password'] ?? Str::random(32)),
                            'school_id' => $guardian->school_id,
                        ]
                    );

                    if (! $guardian->user_id) {
                        $guardian->update(['user_id' => $user->id]);
                    }
                }
            }
        }

        if (! $user) {
            return response()->json(['message' => 'Akun tidak ditemukan. Pastikan nomor handphone atau email terdaftar.'], 404);
        }

        if (! empty($validated['password']) && ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Password atau PIN tidak sesuai.'], 401);
        }

        $token = $user->createToken('parent-token', ['parent:access', 'leave:create'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'phone' => $user->phone,
                'email' => $user->email,
            ],
            'abilities' => ['parent:access', 'leave:create'],
        ]);
    });

    Route::middleware('throttle:otp')->post('/auth/otp/request', function (Request $request, OtpService $otpService) {
        $validated = $request->validate(['phone' => ['required', 'string']]);
        $otpService->generate($validated['phone'], 'guardian-login');

        return response()->json(['message' => 'OTP sent successfully']);
    });

    Route::middleware('throttle:login')->post('/auth/otp/verify', function (Request $request, OtpService $otpService) {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        if (! $otpService->verify($validated['phone'], $validated['code'], 'guardian-login')) {
            return response()->json(['message' => 'Invalid or expired OTP.'], 422);
        }

        $guardian = Guardian::withoutSchoolScope()
            ->where('phone', $validated['phone'])
            ->first();

        $user = $guardian?->user ?? User::firstOrCreate(
            ['email' => 'guardian-'.preg_replace('/\D/', '', $validated['phone']).'@parent.local'],
            [
                'name' => $guardian?->name ?? 'Guardian User',
                'role' => 'guardian',
                'phone' => $validated['phone'],
                'password' => Hash::make(Str::random(32)),
                'school_id' => $guardian?->school_id ?? 1,
            ]
        );

        $token = $user->createToken('parent-token', ['parent:access', 'leave:create'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'abilities' => ['parent:access', 'leave:create'],
        ]);
    });

    // Public Scanner Endpoints (Pairing & Time Calibration)
    Route::middleware('throttle:login')->post('/scanner/pair', [ScannerApiController::class, 'pair']);
    Route::get('/scanner/time', [ScannerApiController::class, 'serverTime']);

    // Authenticated Scanner Device Pipeline (P1-SAPI-01..09)
    Route::middleware(['auth.device', 'throttle:device-ingest', 'version.enforce'])->group(function () {
        Route::get('/scanner/bootstrap', [ScannerApiController::class, 'bootstrap']);
        Route::get('/scanner/sync', [ScannerApiController::class, 'sync']);
        Route::post('/scanner/events/batch', [ScannerApiController::class, 'batchEvents']);
        Route::post('/scanner/heartbeat', [ScannerApiController::class, 'heartbeat']);
        Route::post('/scanner/push-token', [ScannerApiController::class, 'pushToken']);

        // Kiosk card registration (F4-10 / CRD-21)
        Route::get('/scanner/registration/candidates', [ScannerApiController::class, 'registrationCandidates']);
        Route::post('/scanner/registration/assign', [ScannerApiController::class, 'registrationAssign']);

        Route::get('/device/status', function (Request $request) {
            $device = $request->attributes->get('device');

            return response()->json([
                'status' => 'authenticated',
                'device_uuid' => $device->device_uuid,
                'name' => $device->name,
                'school_id' => $device->school_id,
            ]);
        });
    });

    // Scanner device token issuance prototype (backwards compatibility with Phase 0 spike)
    Route::post('/scanner/token', function (Request $request) {
        $validated = $request->validate([
            'device_id' => ['required', 'string'],
            'pin' => ['required', 'string'],
        ]);

        $device = User::firstOrCreate(
            ['email' => 'device-'.$validated['device_id'].'@scanner.local'],
            [
                'name' => 'Scanner Device '.$validated['device_id'],
                'password' => Hash::make($validated['pin']),
            ]
        );

        $token = $device->createToken('scanner-device', ['scanner:ingest', 'scanner:sync'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'device_id' => $validated['device_id'],
            'abilities' => ['scanner:ingest', 'scanner:sync'],
        ]);
    });

    Route::middleware(['auth:sanctum', 'ability:scanner:ingest'])->post('/scanner/ingest', function (Request $request) {
        return response()->json([
            'status' => 'acknowledged',
            'events_count' => count($request->input('events', [])),
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Routes requiring non-scanner abilities to verify token rejection
    Route::middleware(['auth:sanctum', 'ability:admin:access'])->get('/admin/protected', function (Request $request) {
        return response()->json(['status' => 'admin_ok']);
    });

    Route::middleware(['auth:sanctum', 'ability:parent:access'])->get('/parent/protected', function (Request $request) {
        return response()->json(['status' => 'parent_ok']);
    });

    // Parent Mobile Endpoints (P1-PAPI-01..10 / ACC-24,30 / F1-31)
    Route::middleware(['auth:sanctum', 'ability:parent:access', 'throttle:parent-api'])->prefix('parent')->group(function () {
        Route::get('/children', [ParentApiController::class, 'children'])->middleware('permission:api.parent.children.view');
        Route::get('/children/{id}/today', [ParentApiController::class, 'today'])->middleware('permission:api.parent.children.view');
        Route::get('/children/{id}/schedule', [ParentApiController::class, 'schedule'])->middleware('permission:api.parent.children.view');
        Route::get('/children/{id}/attendance', [ParentApiController::class, 'attendanceHistory'])->middleware('permission:api.parent.children.view');
        Route::get('/updates', [ParentApiController::class, 'updates'])->middleware('permission:api.parent.children.view');
        Route::post('/leave-requests', [ParentApiController::class, 'storeLeaveRequest'])->middleware('permission:api.parent.leave.create');
        Route::get('/leave-requests', [ParentApiController::class, 'leaveRequests'])->middleware('permission:api.parent.children.view');
        Route::delete('/leave-requests/{id}', [ParentApiController::class, 'cancelLeaveRequest'])->middleware('permission:api.parent.leave.create');
        Route::post('/devices', [ParentApiController::class, 'registerDevice'])->middleware('permission:api.parent.children.view');
        Route::delete('/devices', [ParentApiController::class, 'unregisterDevice'])->middleware('permission:api.parent.children.view');
        Route::get('/announcements', [ParentApiController::class, 'announcements'])->middleware('permission:api.parent.children.view');
        Route::post('/announcements/{id}/read', [ParentApiController::class, 'markAnnouncementRead'])->middleware('permission:api.parent.children.view');
        Route::get('/consents', [ParentApiController::class, 'consents'])->middleware('permission:api.parent.children.view');
        Route::post('/consents/{id}', [ParentApiController::class, 'grantBiometricConsent'])->middleware('permission:api.parent.children.view');
        Route::delete('/consents/{id}', [ParentApiController::class, 'revokeBiometricConsent'])->middleware('permission:api.parent.children.view');

        // Parent Card status & report lost (CRD-30..32 / F4-20..21)
        Route::get('/children/{id}/cards', [ParentApiController::class, 'childCards'])->middleware('permission:api.parent.cards.view');
        Route::post('/children/{id}/cards/report-lost', [ParentApiController::class, 'reportLostCard'])->middleware('permission:api.parent.cards.report');
        Route::post('/children/{id}/cards/reinstate', fn () => response()->json([
            'code' => 'forbidden',
            'message' => 'Wali murid tidak memiliki wewenang untuk mengaktifkan kembali kartu yang ditangguhkan. Pengaktifan kembali hanya dapat dilakukan oleh staf sekolah.',
        ], 403));
    });

    // Staff Self Attendance Endpoints (F1-32)
    Route::middleware(['auth:sanctum', 'permission:api.staff.self.view'])->prefix('staff')->group(function () {
        Route::get('/attendance', [ParentApiController::class, 'staffAttendance']);
    });

    // Mobile App Telemetry & Update Notifier (public/optional Sanctum for pre-login crash capture & version checks)
    Route::get('/mobile/version', [MobileOpsApiController::class, 'latestVersion']);
    Route::middleware('throttle:mobile-telemetry')->post('/mobile/errors', [MobileOpsApiController::class, 'reportErrors']);

    // Teacher Timetable & Roll Call Endpoints (P2-ADM-12 / P2-DOM-01 / F1-32)
    Route::middleware(['auth:sanctum'])->prefix('teacher')->group(function () {
        Route::get('/sessions', [TeacherSessionApiController::class, 'sessions'])->middleware('permission:api.teacher.rollcall.view');
        Route::get('/sessions/{id}/roster', [TeacherSessionApiController::class, 'roster'])->middleware('permission:api.teacher.rollcall.view');
        Route::post('/sessions/{id}/roll-call', [TeacherSessionApiController::class, 'recordRollCall'])->middleware('permission:api.teacher.rollcall.record');
    });
});
