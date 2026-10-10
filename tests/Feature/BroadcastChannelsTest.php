<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin channel authorization allows authenticated school admin', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/broadcasting/auth', [
        'channel_name' => 'private-admin.school.1',
        'socket_id' => '1234.5678',
    ]);

    $response->assertSuccessful();
});

test('device channel authorization allows authenticated device', function () {
    $deviceUser = User::factory()->create([
        'email' => 'device-kiosk-01@scanner.local',
    ]);

    $response = $this->actingAs($deviceUser)->post('/broadcasting/auth', [
        'channel_name' => 'private-device.kiosk-01',
        'socket_id' => '1234.5678',
    ]);

    $response->assertSuccessful();
});

test('unauthenticated request to private channel is rejected', function () {
    $response = $this->post('/broadcasting/auth', [
        'channel_name' => 'private-admin.school.1',
        'socket_id' => '1234.5678',
    ]);

    $response->assertForbidden();
});
