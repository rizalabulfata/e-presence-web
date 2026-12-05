<?php

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    // School A: SMP
    $this->schoolA = School::create([
        'code' => 'SMPN1',
        'name' => 'SMP Negeri 1 Surabaya',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    // School B: SMA
    $this->schoolB = School::create([
        'code' => 'SMAN2',
        'name' => 'SMA Negeri 2 Surabaya',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    // Single unified Parent User
    $this->parentUser = User::create([
        'name' => 'Bapak Hartono',
        'email' => 'hartono@family.com',
        'phone' => '081234567899',
        'password' => Hash::make('password123'),
        'role' => 'parent',
        'school_id' => $this->schoolA->id,
    ]);

    // Child 1 in School A
    $this->child1 = Person::create([
        'school_id' => $this->schoolA->id,
        'type' => 'student',
        'identifier_number' => 'NIS-SMP-001',
        'name' => 'Dimas Hartono',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $this->guardianA = Guardian::create([
        'school_id' => $this->schoolA->id,
        'user_id' => $this->parentUser->id,
        'name' => 'Bapak Hartono',
        'phone' => '081234567899',
        'email' => 'hartono@family.com',
    ]);
    $this->guardianA->persons()->attach($this->child1->id);

    // Child 2 in School B
    $this->child2 = Person::create([
        'school_id' => $this->schoolB->id,
        'type' => 'student',
        'identifier_number' => 'NIS-SMA-999',
        'name' => 'Rina Hartono',
        'gender' => 'female',
        'status' => 'active',
    ]);

    $this->guardianB = Guardian::create([
        'school_id' => $this->schoolB->id,
        'user_id' => $this->parentUser->id,
        'name' => 'Bapak Hartono',
        'phone' => '081234567899',
        'email' => 'hartono@family.com',
    ]);
    $this->guardianB->persons()->attach($this->child2->id);

    $this->parentToken = $this->parentUser->createToken('parent-token', ['parent:access'])->plainTextToken;
});

test('parent can retrieve children across multiple schools with correct tenant attribution', function () {
    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/children');

    $response->assertStatus(200);
    $children = collect($response->json('children'));

    expect($children)->toHaveCount(2);

    $c1 = $children->firstWhere('id', $this->child1->id);
    $c2 = $children->firstWhere('id', $this->child2->id);

    expect($c1['name'])->toBe('Dimas Hartono')
        ->and($c1['school']['code'])->toBe('SMPN1')
        ->and($c2['name'])->toBe('Rina Hartono')
        ->and($c2['school']['code'])->toBe('SMAN2');
});

test('parent can access today attendance independently for children in different schools', function () {
    // Dimas in School A is present
    AttendanceDay::create([
        'school_id' => $this->schoolA->id,
        'person_id' => $this->child1->id,
        'date' => now('Asia/Jakarta')->toDateString(),
        'status' => 'present',
        'in_time' => now('Asia/Jakarta')->setTime(6, 45),
        'late_minutes' => 0,
    ]);

    // Rina in School B is sick
    AttendanceDay::create([
        'school_id' => $this->schoolB->id,
        'person_id' => $this->child2->id,
        'date' => now('Asia/Jakarta')->toDateString(),
        'status' => 'sick',
    ]);

    $res1 = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$this->child1->id}/today");
    $res1->assertStatus(200)
        ->assertJsonPath('attendance.status', 'present');

    $res2 = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson("/api/v1/parent/children/{$this->child2->id}/today");
    $res2->assertStatus(200)
        ->assertJsonPath('attendance.status', 'sick');
});

test('parent receives combined announcements from all schools where their children are enrolled', function () {
    // Announcement from School A
    $annA = Announcement::create([
        'school_id' => $this->schoolA->id,
        'title' => 'Pengumuman SMPN 1',
        'content' => 'Pemberitahuan khusus SMP',
        'target_type' => 'all',
        'status' => 'sent',
        'published_at' => now(),
    ]);

    // Announcement from School B
    $annB = Announcement::create([
        'school_id' => $this->schoolB->id,
        'title' => 'Pengumuman SMAN 2',
        'content' => 'Pemberitahuan khusus SMA',
        'target_type' => 'all',
        'status' => 'sent',
        'published_at' => now(),
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.$this->parentToken)
        ->getJson('/api/v1/parent/announcements');

    $response->assertStatus(200);
    $data = collect($response->json('data'));

    expect($data)->toHaveCount(2);
    $ids = $data->pluck('id')->all();
    expect($ids)->toContain($annA->id)
        ->and($ids)->toContain($annB->id);
});
