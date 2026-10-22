<?php

use App\Domain\Authorization\Enums\ApiPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

test('permissions:sync is idempotent and makes no changes on subsequent runs', function () {
    // 1. First run: should synchronize and create missing permissions
    Artisan::call('permissions:sync');

    $initialCount = Permission::count();
    expect($initialCount)->toBeGreaterThan(0);

    // Verify all ApiPermission values exist
    foreach (ApiPermission::values() as $permissionName) {
        expect(Permission::where('name', $permissionName)->where('guard_name', 'web')->exists())->toBeTrue();
    }

    // 2. Second run: should be completely idempotent (zero changes)
    Artisan::call('permissions:sync');

    $secondCount = Permission::count();
    expect($secondCount)->toBe($initialCount);
});
