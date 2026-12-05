<?php

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\ScannerTheme;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = School::create([
        'name' => 'SMPN 1 Surabaya',
        'code' => 'SMPN1SBY',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
        'settings' => [
            'scanner_theme' => 'playful',
        ],
    ]);

    app(CurrentSchool::class)->set($this->school->id);

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->adminUser = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'school_admin',
        'is_active' => true,
    ]);

    $this->adminUser->assignRole('school_admin');
});

test('guest cannot access scanner theme page', function () {
    $this->get('/admin/scanner-theme')
        ->assertRedirect('/admin/login');
});

test('user without shield permission cannot access scanner theme page', function () {
    $unauthorizedUser = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => 'staff',
        'is_active' => true,
    ]);

    $this->actingAs($unauthorizedUser)
        ->get('/admin/scanner-theme')
        ->assertForbidden();
});

test('user with shield permission can access scanner theme page', function () {
    $this->actingAs($this->adminUser)
        ->get('/admin/scanner-theme')
        ->assertSuccessful()
        ->assertSee('Tema Scanner Presensi')
        ->assertSee('Playful', false)
        ->assertSee('Modern Dark Terminal', false)
        ->assertSee('Retro Vintage Terminal', false);
});

test('scanner theme livewire component can change and persist theme', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(ScannerTheme::class)
        ->assertSet('selectedTheme', 'playful')
        ->call('selectTheme', 'modern_dark')
        ->assertSet('selectedTheme', 'modern_dark')
        ->call('selectTheme', 'retro')
        ->assertSet('selectedTheme', 'retro')
        ->call('save')
        ->assertNotified('Tema Scanner Berhasil Diperbarui');

    $this->school->refresh();
    expect($this->school->getScannerTheme())->toBe('retro');
    expect($this->school->settings['scanner_theme'])->toBe('retro');
});

test('scanner theme auto-detects screenshot images from disk', function () {
    $page = new ScannerTheme;

    $playfulScreenshots = $page->getThemeScreenshots('playful');
    expect($playfulScreenshots)->toBeArray();
    expect(count($playfulScreenshots))->toBeGreaterThanOrEqual(1);
    expect($playfulScreenshots[0])->toHaveKeys(['filename', 'url']);
    expect($playfulScreenshots[0]['filename'])->toMatch('/^1\./');

    $darkScreenshots = $page->getThemeScreenshots('modern_dark');
    expect($darkScreenshots)->toBeArray();
    expect(count($darkScreenshots))->toBeGreaterThanOrEqual(1);
    expect($darkScreenshots[0]['filename'])->toMatch('/^1\./');

    $retroScreenshots = $page->getThemeScreenshots('retro');
    expect($retroScreenshots)->toBeArray();
    expect(count($retroScreenshots))->toBeGreaterThanOrEqual(1);
    expect($retroScreenshots[0]['filename'])->toMatch('/^1\./');
});

test('scanner route renders with configured theme', function () {
    // 1. Initial playful theme
    $this->school->setScannerTheme('playful');
    $this->school->save();
    app(CurrentSchool::class)->set($this->school->id);

    $this->get('/scan')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scanner')
            ->where('theme', 'playful')
        );

    // 2. Updated modern_dark theme
    $this->school->setScannerTheme('modern_dark');
    $this->school->save();
    app(CurrentSchool::class)->set($this->school->id);

    $this->get('/scan')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scanner')
            ->where('theme', 'modern_dark')
        );

    // 3. Updated retro theme
    $this->school->setScannerTheme('retro');
    $this->school->save();
    app(CurrentSchool::class)->set($this->school->id);

    $this->get('/scan')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scanner')
            ->where('theme', 'retro')
        );
});
