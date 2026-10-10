<?php

use App\Domain\Shared\Concerns\BelongsToSchool;
use App\Domain\Shared\Contracts\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

// Prototype test model using BelongsToSchool trait
class TestTenantRecord extends Model
{
    use BelongsToSchool;

    protected $table = 'test_tenant_records';

    protected $guarded = [];
}

beforeEach(function () {
    Schema::create('test_tenant_records', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('school_id');
        $table->string('name');
        $table->timestamps();
    });
});

test('belongs to school trait automatically fills current school_id on create', function () {
    $currentSchool = app(CurrentSchool::class);
    $currentSchool->set(1);

    $record = TestTenantRecord::create(['name' => 'School 1 Student']);

    expect($record->school_id)->toBe(1);
});

test('two-school isolation test ensures complete query isolation between schools', function () {
    $currentSchool = app(CurrentSchool::class);

    // Create record in School 1 context
    $currentSchool->set(1);
    $school1Record = TestTenantRecord::create(['name' => 'Alice in School 1']);

    // Create record in School 2 context
    $currentSchool->set(2);
    $school2Record = TestTenantRecord::create(['name' => 'Bob in School 2']);

    // School 2 context should only see Bob
    expect(TestTenantRecord::count())->toBe(1);
    expect(TestTenantRecord::first()->name)->toBe('Bob in School 2');
    expect(TestTenantRecord::find($school1Record->id))->toBeNull();

    // Switch back to School 1 context
    $currentSchool->set(1);
    expect(TestTenantRecord::count())->toBe(1);
    expect(TestTenantRecord::first()->name)->toBe('Alice in School 1');
    expect(TestTenantRecord::find($school2Record->id))->toBeNull();

    // Global bypass scope allows administrative aggregation
    expect(TestTenantRecord::withoutSchoolScope()->count())->toBe(2);
});
