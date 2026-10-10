<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('scanner device token can ingest scans but is rejected from admin and parent endpoints', function () {
    $device = User::factory()->create([
        'email' => 'device-kiosk-01@scanner.local',
    ]);

    $token = $device->createToken('scanner-device', ['scanner:ingest', 'scanner:sync'])->plainTextToken;

    // Ingest is allowed
    $ingestResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/scanner/ingest', [
            'events' => [
                ['identifier_hash' => 'A1B2C3D4', 'scanned_at' => now()->toISOString()],
            ],
        ]);

    $ingestResponse->assertSuccessful()
        ->assertJson([
            'status' => 'acknowledged',
            'events_count' => 1,
        ]);

    // Admin protected route is forbidden (403)
    $adminResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/admin/protected');

    $adminResponse->assertForbidden();

    // Parent protected route is forbidden (403)
    $parentResponse = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/parent/protected');

    $parentResponse->assertForbidden();
});

test('operator session login returns token with operator abilities', function () {
    $operator = User::factory()->create([
        'email' => 'operator@school.sch.id',
        'password' => Hash::make('secret123'),
    ]);

    $loginResponse = $this->postJson('/api/v1/operator/login', [
        'email' => 'operator@school.sch.id',
        'password' => 'secret123',
    ]);

    $loginResponse->assertSuccessful()
        ->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'email'],
            'abilities',
        ]);
});
