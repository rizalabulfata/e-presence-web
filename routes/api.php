<?php

use App\Domain\Roster\Models\Guardian;
use App\Domain\Shared\Services\OtpService;
use App\Http\Controllers\Api\ParentApiController;
use App\Http\Controllers\Api\ScannerApiController;
use App\Http\Controllers\Api\TeacherSessionApiController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::prefix('v1')->group(function () {
    // Operator session login
    Route::middleware('throttle:login')->post('/operator/login', function (Request $request) {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid operator credentials'], 401);
        }

        $token = $user->createToken('operator-token', ['operator:scan', 'scanner:manage'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'abilities' => ['operator:scan', 'scanner:manage'],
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

    // Parent Mobile Endpoints (P1-PAPI-01..10)
    Route::middleware(['auth:sanctum', 'ability:parent:access', 'throttle:parent-api'])->prefix('parent')->group(function () {
        Route::get('/children', [ParentApiController::class, 'children']);
        Route::get('/children/{id}/today', [ParentApiController::class, 'today']);
        Route::get('/children/{id}/attendance', [ParentApiController::class, 'attendanceHistory']);
        Route::get('/updates', [ParentApiController::class, 'updates']);
        Route::post('/leave-requests', [ParentApiController::class, 'storeLeaveRequest']);
        Route::get('/leave-requests', [ParentApiController::class, 'leaveRequests']);
        Route::delete('/leave-requests/{id}', [ParentApiController::class, 'cancelLeaveRequest']);
        Route::post('/devices', [ParentApiController::class, 'registerDevice']);
        Route::delete('/devices', [ParentApiController::class, 'unregisterDevice']);
        Route::get('/announcements', [ParentApiController::class, 'announcements']);
        Route::post('/announcements/{id}/read', [ParentApiController::class, 'markAnnouncementRead']);
        Route::get('/consents', [ParentApiController::class, 'consents']);
        Route::post('/consents/{id}', [ParentApiController::class, 'grantBiometricConsent']);
        Route::delete('/consents/{id}', [ParentApiController::class, 'revokeBiometricConsent']);
    });

    Route::middleware(['auth:sanctum'])->prefix('staff')->group(function () {
        Route::get('/attendance', [ParentApiController::class, 'staffAttendance']);
    });

    // Teacher Timetable & Roll Call Endpoints (P2-ADM-12 / P2-DOM-01)
    Route::middleware(['auth:sanctum'])->prefix('teacher')->group(function () {
        Route::get('/sessions', [TeacherSessionApiController::class, 'sessions']);
        Route::get('/sessions/{id}/roster', [TeacherSessionApiController::class, 'roster']);
        Route::post('/sessions/{id}/roll-call', [TeacherSessionApiController::class, 'recordRollCall']);
    });
});
