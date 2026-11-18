<?php

declare(strict_types=1);

use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\LoginAppearance;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->school = School::first();
    app(CurrentSchool::class)->set($this->school->id);
    setPermissionsTeamId($this->school->id);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->superAdmin = User::where('email', 'superadmin@platform.test')->first();
    $this->schoolAdmin = User::where('email', 'admin@school.sch.id')->first();
    $this->staff = User::where('email', 'tu@school.sch.id')->first();
});

test('super admin can access login appearance page', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(LoginAppearance::class)
        ->assertSuccessful();
});

test('school admin and staff are forbidden from accessing login appearance page', function () {
    $this->actingAs($this->schoolAdmin);

    Livewire::test(LoginAppearance::class)
        ->assertForbidden();

    $this->actingAs($this->staff);

    Livewire::test(LoginAppearance::class)
        ->assertForbidden();
});

test('saving appearance settings updates database and creates audit log', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(LoginAppearance::class)
        ->set('theme', LoginTheme::Retro->value)
        ->set('options.title', 'Custom School Gate')
        ->call('save')
        ->assertHasNoErrors();

    $setting = LoginAppearanceSetting::current();
    expect($setting->theme)->toBe(LoginTheme::Retro)
        ->and($setting->options['title'])->toBe('Custom School Gate');

    $this->assertDatabaseHas('audit_logs', [
        'event' => 'login_appearance.updated',
        'user_id' => $this->superAdmin->id,
    ]);
});

test('super admin can reset appearance settings to default', function () {
    $this->actingAs($this->superAdmin);

    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Retro,
        'options' => ['title' => 'Changed Title'],
    ]);

    Livewire::test(LoginAppearance::class)
        ->call('resetToDefault')
        ->assertHasNoErrors();

    $setting = LoginAppearanceSetting::current();
    expect($setting->theme)->toBe(LoginTheme::Classic)
        ->and($setting->options['title'])->toBe('School E-Presence');
});

test('saving form behavior and theme customization options persists to database', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(LoginAppearance::class)
        ->set('theme', LoginTheme::Retro->value)
        ->set('options.show_remember_me', false)
        ->set('options.show_forgot_password', true)
        ->set('options.show_password_toggle', true)
        ->set('options.caps_hint', false)
        ->set('options.paper_tone', 'sepia')
        ->set('options.grain_intensity', 65)
        ->set('options.show_stamp', false)
        ->call('save')
        ->assertHasNoErrors();

    $setting = LoginAppearanceSetting::current();
    expect($setting->theme)->toBe(LoginTheme::Retro)
        ->and($setting->options['show_remember_me'])->toBeFalse()
        ->and($setting->options['show_forgot_password'])->toBeTrue()
        ->and($setting->options['show_password_toggle'])->toBeTrue()
        ->and($setting->options['caps_hint'])->toBeFalse()
        ->and($setting->options['paper_tone'])->toBe('sepia')
        ->and($setting->options['grain_intensity'])->toBe(65)
        ->and($setting->options['show_stamp'])->toBeFalse();
});
