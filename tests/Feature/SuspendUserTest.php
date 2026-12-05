<?php

declare(strict_types=1);

use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('suspending a user revokes sanctum tokens and invalidates sessions immediately', function () {
    $school = School::create([
        'name' => 'SMPN 2 Bandung',
        'code' => 'SMPN2BDG',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $user = User::create([
        'name' => 'Parent User',
        'email' => 'parent@test.local',
        'password' => Hash::make('password'),
        'school_id' => $school->id,
        'role' => 'guardian',
        'is_active' => true,
    ]);

    // Issue a Sanctum token
    $token = $user->createToken('mobile-app', ['parent:access'])->plainTextToken;

    // Simulate an active web session
    DB::table('sessions')->insert([
        'id' => 'session_test_123',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PHPUnit',
        'payload' => serialize(['user' => $user->id]),
        'last_activity' => time(),
    ]);

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1)
        ->and($user->tokens()->count())->toBe(1);

    // 1. Authenticated request with Bearer token succeeds
    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/parent/protected');

    $response->assertOk()
        ->assertJson(['status' => 'parent_ok']);

    // 2. Suspend the user
    $user->suspend();
    auth()->forgetGuards();

    expect($user->fresh()->is_active)->toBeFalse()
        ->and($user->tokens()->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    // 3. Subsequent request with previous token must be rejected (401 Unauthorized)
    $rejectedResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/parent/protected');

    $rejectedResponse->assertUnauthorized();

    // 4. Reactivate user: is_active becomes true, but revoked tokens remain invalid
    $user->reactivate();
    auth()->forgetGuards();

    expect($user->fresh()->is_active)->toBeTrue();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/parent/protected')
        ->assertUnauthorized();
});
