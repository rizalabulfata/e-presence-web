<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Operator session login prototype
    Route::post('/operator/login', function (Request $request) {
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
