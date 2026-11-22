<?php

declare(strict_types=1);

use App\Domain\LoginAppearance\Enums\LoginTheme;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\LoginAppearance\Services\LoginAppearanceResolver;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Filament\Pages\IndexLoginAppearance;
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
    setPermissionsTeamId($this->school->id);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->superAdmin = User::where('email', 'superadmin@platform.test')->first();
    $this->schoolAdmin = User::where('email', 'admin@school.sch.id')->first();
    $this->staff = User::where('email', 'tu@school.sch.id')->first();

    app(LoginAppearanceResolver::class)->clearCache();
});

test('index landing page renders 3 big centered buttons for login, presensi kehadiran, and presensi kelas', function () {
    $response = $this->get(route('home'));

    $response->assertSuccessful();

    // 1. Login Aplikasi button and route
    $response->assertSee('Login Aplikasi');
    $response->assertSee(url('/admin/login'));

    // 2. Presensi Kehadiran button and route
    $response->assertSee('Presensi Kehadiran');
    $response->assertSee(url('/scan'));

    // 3. Presensi Kelas button and route
    $response->assertSee('Presensi Kelas');
    $response->assertSee(url('/admin/timetable-sessions'));
});

test('index landing page applies active appearance settings and theme customization', function () {
    LoginAppearanceSetting::current()->update([
        'theme' => LoginTheme::Retro,
        'options' => [
            'title' => 'Portal Terpadu SMPN 1',
            'tagline' => 'Presensi Mandiri & Pelajaran Terintegrasi',
            'paper_tone' => 'sepia',
            'stamp_text' => 'TERCATAT',
        ],
    ]);
    app(LoginAppearanceResolver::class)->clearCache();

    $response = $this->get(route('home'));
    $response->assertSuccessful();

    $response->assertSee('data-login-theme="retro"', false);
    $response->assertSee('Portal Terpadu SMPN 1');
    $response->assertSee('Presensi Mandiri & Pelajaran Terintegrasi');
});

test('index landing page supports signed temporary preview token', function () {
    /** @var LoginAppearanceResolver $resolver */
    $resolver = app(LoginAppearanceResolver::class);
    $token = $resolver->createPreviewToken(LoginTheme::Modern->value, [
        'title' => 'Preview Modern School',
        'tagline' => 'Live Preview Tagline Test',
    ]);

    $previewUrl = URL::temporarySignedRoute(
        'home',
        now()->addMinutes(15),
        [
            'preview_token' => $token,
            'lp_preview' => 1,
            'lp_dark' => 1,
        ]
    );

    $response = $this->get($previewUrl);
    $response->assertSuccessful();

    $response->assertSee('data-login-theme="modern"', false);
    $response->assertSee('Preview Modern School');
    $response->assertSee('Live Preview Tagline Test');
    $response->assertSee('dark');
});

test('super admin can access index-login-appearance page and toggle preview target', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(IndexLoginAppearance::class)
        ->assertSuccessful()
        ->assertSet('previewTarget', 'index')
        ->set('previewTarget', 'login')
        ->assertSet('previewTarget', 'login');
});

test('school admin and staff are forbidden from accessing index-login-appearance page', function () {
    $this->actingAs($this->schoolAdmin);

    Livewire::test(IndexLoginAppearance::class)
        ->assertForbidden();

    $this->actingAs($this->staff);

    Livewire::test(IndexLoginAppearance::class)
        ->assertForbidden();
});

test('route /admin/login-appearance redirects to /admin/index-login-appearance', function () {
    $this->actingAs($this->superAdmin);

    $response = $this->get('/admin/login-appearance');
    $response->assertRedirect('/admin/index-login-appearance');
});
