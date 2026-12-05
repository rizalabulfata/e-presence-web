<?php

declare(strict_types=1);

use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->school = School::first();
    app(CurrentSchool::class)->set($this->school->id);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('guest can access login page with classic theme', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Classic,
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee('fi-simple-main')
        ->assertSee('fi-btn');
});

test('guest can access login page with retro theme', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Retro,
        'options' => [
            'title' => 'Retro Vintage Portal',
            'show_stamp' => true,
            'stamp_text' => 'OFFICIAL',
        ],
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee('lp-scene--retro')
        ->assertSee('Retro Vintage Portal')
        ->assertSee('OFFICIAL');
});

test('guest can access login page with animated theme', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Animated,
        'options' => [
            'title' => 'Animated Living Portal',
            'animation_style' => 'particles',
        ],
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee('lp-scene--animated')
        ->assertSee('Animated Living Portal')
        ->assertSee('lp-canvas');
});

test('guest can access login page with modern split theme', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Modern,
        'options' => [
            'title' => 'Modern Split Portal',
            'layout' => 'split',
            'show_feature_highlights' => true,
        ],
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee('lp-scene--modern')
        ->assertSee('lp-modern-hero')
        ->assertSee('Modern Split Portal');
});

test('guest can access login page with modern centered glass theme', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Modern,
        'options' => [
            'title' => 'Modern Glass Portal',
            'layout' => 'centered',
            'glass_effect' => true,
        ],
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee('lp-scene--modern')
        ->assertSee('Modern Glass Portal');
});

test('user can authenticate via login form', function () {
    $user = User::factory()->create([
        'school_id' => $this->school->id,
        'password' => bcrypt('secret12345'),
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $user->email,
            'password' => 'secret12345',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

test('preview mode prevents authentication', function () {
    $user = User::factory()->create([
        'school_id' => $this->school->id,
        'password' => bcrypt('secret12345'),
    ]);

    Livewire::test(Login::class)
        ->set('isPreview', true)
        ->fillForm([
            'email' => $user->email,
            'password' => 'secret12345',
        ])
        ->call('authenticate');

    $this->assertGuest();
});

test('guest cannot force a theme with unsigned preview parameter', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Classic,
    ]);

    // Attempt to pass rogue unsigned preview param
    $response = $this->get('/admin/login?preview_token=fake_unsigned_token');

    $response->assertSuccessful();
    // Resolver should remain Classic
    expect(app(LoginAppearanceResolver::class)->theme())->toBe(LoginTheme::Classic);
});

test('valid signed preview route renders successfully', function () {
    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Classic->value, [
        'title' => 'Preview Gate Pass',
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'filament.admin.auth.login',
        now()->addMinutes(10),
        ['preview_token' => $token]
    );

    $response = $this->get($signedUrl);
    $response->assertSuccessful()
        ->assertSee('Preview Gate Pass');
});

test('render hooks only execute on login page and do not leak to dashboard', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Retro,
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $superAdmin = User::where('email', 'superadmin@platform.test')->first();

    $response = $this->actingAs($superAdmin)->get('/admin');

    $response->assertSuccessful()
        ->assertDontSee('lp-scene--retro')
        ->assertDontSee('data-login-theme');
});

test('authenticated admin can view signed preview without being redirected to dashboard', function () {
    $superAdmin = User::where('email', 'superadmin@platform.test')->first();

    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Retro->value, [
        'title' => 'Admin Live Preview Test',
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'filament.admin.auth.login',
        now()->addMinutes(15),
        ['preview_token' => $token, 'lp_preview' => 1]
    );

    // As an authenticated super admin opening the preview URL:
    $response = $this->actingAs($superAdmin)->get($signedUrl);

    // Must be successful (200), not a redirect (302) to dashboard
    $response->assertSuccessful()
        ->assertSee('lp-scene--retro')
        ->assertSee('Admin Live Preview Test')
        ->assertDontSee('fi-simple-layout-header')
        ->assertDontSee('SimpleUserMenu');
});

test('form behavior toggles apply in preview mode', function () {
    $superAdmin = User::where('email', 'superadmin@platform.test')->first();

    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Classic->value, [
        'show_remember_me' => false,
        'show_forgot_password' => true,
        'show_password_toggle' => true,
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'filament.admin.auth.login',
        now()->addMinutes(15),
        ['preview_token' => $token, 'lp_preview' => 1]
    );

    $response = $this->actingAs($superAdmin)->get($signedUrl);

    $response->assertSuccessful()
        ->assertSee(__('filament-panels::auth/pages/login.actions.request_password_reset.label'))
        ->assertDontSee('data.remember');
});

test('theme customizations apply in preview mode', function () {
    $superAdmin = User::where('email', 'superadmin@platform.test')->first();

    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Retro->value, [
        'paper_tone' => 'sepia',
        'show_stamp' => false,
        'caps_hint' => false,
    ]);

    $signedUrl = URL::temporarySignedRoute(
        'filament.admin.auth.login',
        now()->addMinutes(15),
        ['preview_token' => $token, 'lp_preview' => 1]
    );

    $response = $this->actingAs($superAdmin)->get($signedUrl);

    $response->assertSuccessful()
        ->assertSee('lp-scene--retro')
        ->assertSee('paper')
        ->assertSee('sepia')
        ->assertSee('stamp')
        ->assertSee('caps');
});

test('preview mode can toggle dark mode via query parameter', function () {
    $superAdmin = User::where('email', 'superadmin@platform.test')->first();

    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Modern->value, []);

    $signedDarkUrl = URL::temporarySignedRoute(
        'filament.admin.auth.login',
        now()->addMinutes(15),
        ['preview_token' => $token, 'lp_preview' => 1, 'lp_dark' => 1]
    );

    $response = $this->actingAs($superAdmin)->get($signedDarkUrl);

    $response->assertSuccessful()
        ->assertSee('r.classList.add(\'dark\')', false);
});

test('guest on non-classic login page sees theme mode switcher toggle', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Retro,
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertSee(__('login_appearance.actions.toggle_dark_mode'))
        ->assertSee('theme-changed');
});
