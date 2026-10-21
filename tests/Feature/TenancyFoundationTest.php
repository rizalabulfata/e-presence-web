<?php

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Middleware\SetCurrentSchoolJobMiddleware;
use App\Domain\Shared\Models\TenantModel;
use App\Domain\Tenancy\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school1 = School::create([
        'name' => 'School One',
        'code' => 'SCH-01',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
    ]);

    $this->school2 = School::create([
        'name' => 'School Two',
        'code' => 'SCH-02',
        'timezone' => 'Asia/Makassar',
        'locale' => 'en',
    ]);
});

test('current school resolver and helper functions return tenant context', function () {
    $currentSchool = app(CurrentSchool::class);
    $currentSchool->set($this->school1->id);

    expect(tenant_id())->toBe($this->school1->id);
    expect(tenant_school()?->id)->toBe($this->school1->id);
    expect(tenant_timezone())->toBe('Asia/Jakarta');
    expect(tenant_cache_key('stats'))->toBe("school:{$this->school1->id}:stats");
    expect(tenant_channel_name('kiosk'))->toBe("school.{$this->school1->id}.kiosk");
    expect(tenant_storage_path('photos/avatar.jpg'))->toBe("schools/{$this->school1->id}/photos/avatar.jpg");
});

test('queue job middleware restores school context from job payload', function () {
    $currentSchool = app(CurrentSchool::class);
    $currentSchool->set(null);

    $job = new class($this->school2->id)
    {
        public function __construct(public int $schoolId) {}
    };

    $middleware = new SetCurrentSchoolJobMiddleware;
    $ran = false;

    $middleware->handle($job, function ($passedJob) use (&$ran, $currentSchool) {
        $ran = true;
        expect($currentSchool->get())->toBe($this->school2->id);
    });

    expect($ran)->toBeTrue();
});

test('tenant models enforce bidirectional multi-school query isolation', function () {
    $currentSchool = app(CurrentSchool::class);

    // Create person in School 1
    $currentSchool->set($this->school1->id);
    $p1 = Person::create([
        'identifier_number' => 'NIS-101',
        'name' => 'Student School 1',
        'gender' => 'male',
        'status' => 'active',
    ]);

    // Create person in School 2
    $currentSchool->set($this->school2->id);
    $p2 = Person::create([
        'identifier_number' => 'NIS-102',
        'name' => 'Student School 2',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // In School 2 context, only School 2 student is returned
    expect(Person::count())->toBe(1);
    expect(Person::first()->name)->toBe('Student School 2');
    expect(Person::find($p1->id))->toBeNull();

    // Switch to School 1 context
    $currentSchool->set($this->school1->id);
    expect(Person::count())->toBe(1);
    expect(Person::first()->name)->toBe('Student School 1');
    expect(Person::find($p2->id))->toBeNull();

    // Superadmin bypass
    expect(Person::withoutSchoolScope()->count())->toBe(2);
});

test('schoolUnique validation rule allows same identifier across different schools', function () {
    $currentSchool = app(CurrentSchool::class);

    // School 1 has student NIS-999
    $currentSchool->set($this->school1->id);
    Person::create([
        'identifier_number' => 'NIS-999',
        'name' => 'Alice',
        'gender' => 'female',
        'status' => 'active',
    ]);

    // In School 1, duplicate NIS-999 fails validation
    $validator1 = Validator::make(
        ['nis' => 'NIS-999'],
        ['nis' => [TenantModel::schoolUnique('persons', 'identifier_number')]]
    );
    expect($validator1->fails())->toBeTrue();

    // In School 2, same NIS-999 is valid because it's a different school
    $currentSchool->set($this->school2->id);
    $validator2 = Validator::make(
        ['nis' => 'NIS-999'],
        ['nis' => [TenantModel::schoolUnique('persons', 'identifier_number')]]
    );
    expect($validator2->passes())->toBeTrue();
});
