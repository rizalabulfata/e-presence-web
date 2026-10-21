<?php

use App\Domain\Roster\Models\Guardian;
use App\Domain\Shared\Services\OtpService;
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

    // Guardian OTP login endpoints (P1-AUTH-08, P1-AUTH-09)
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

    // Scanner device token issuance prototype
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

    // Device Token Ingestion & Presence (P1-AUTH-06, P1-AUTH-07)
    Route::middleware(['auth.device', 'throttle:device-ingest'])->group(function () {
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

    // Device token accepted endpoint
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
});
