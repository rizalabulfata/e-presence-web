<?php

declare(strict_types=1);

use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('landing page switches copy between indonesian and english via locale endpoints', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Login Aplikasi')
        ->assertSee('Presensi Kehadiran')
        ->assertSee('Presensi Kelas');

    $this->from(route('home'))
        ->post(route('locale.switch'), ['locale' => 'en'])
        ->assertRedirect(route('home'))
        ->assertSessionHas('locale', 'en')
        ->assertCookie('filament_language_switch_locale', 'en');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Application Login')
        ->assertSee('Gate Attendance')
        ->assertSee('Class Attendance');

    $this->from(route('home'))
        ->get(route('locale.set', ['locale' => 'id']))
        ->assertRedirect(route('home'))
        ->assertSessionHas('locale', 'id');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Login Aplikasi');
});

test('locale endpoints validate supported locales and return json when requested', function () {
    $this->postJson(route('locale.switch'), ['locale' => 'en'])
        ->assertOk()
        ->assertJson(['locale' => 'en'])
        ->assertSessionHas('locale', 'en');

    $this->postJson(route('locale.switch'), ['locale' => 'fr'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['locale']);

    $this->get(route('locale.set', ['locale' => 'fr']))
        ->assertNotFound();
});

test('scanner inertia page shares active locale prop across switches', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->get('/scan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'id')
            ->where('supportedLocales', ['id', 'en'])
        );

    $this->postJson(route('locale.switch'), ['locale' => 'en'])
        ->assertOk()
        ->assertJson(['locale' => 'en']);

    $this->get('/scan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
});

test('subject scan page renders english translations when locale is switched to en', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = School::firstOrFail();
    app(CurrentSchool::class)->set($school->id);
    setPermissionsTeamId($school->id);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school_admin',
        'locale' => 'id',
        'is_active' => true,
    ]);
    $admin->assignRole('school_admin');

    $subject = Subject::create([
        'school_id' => $school->id,
        'name' => 'Matematika',
        'code' => 'MAT-01',
        'unique_code' => 'subj-locale-01',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->postJson(route('locale.switch'), ['locale' => 'en'])
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('scan.subject', ['code' => $subject->unique_code]))
        ->assertOk()
        ->assertSee('Class Attendance: Matematika')
        ->assertSee('No Timetable Sessions Yet');

    $this->actingAs($admin)
        ->postJson(route('locale.switch'), ['locale' => 'id'])
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('scan.subject', ['code' => $subject->unique_code]))
        ->assertOk()
        ->assertSee('Presensi Kelas: Matematika')
        ->assertSee('Belum Ada Jadwal Pelajaran');
});

test('filament admin scanner theme pages localize without emojis or dev filesystem paths', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $school = School::firstOrFail();
    app(CurrentSchool::class)->set($school->id);

    $admin = User::factory()->create([
        'school_id' => $school->id,
        'role' => 'school_admin',
        'locale' => 'en',
        'is_active' => true,
    ]);
    setPermissionsTeamId($school->id);
    $admin->assignRole('school_admin');

    $this->actingAs($admin)
        ->get('/admin/scanner-theme')
        ->assertOk()
        ->assertSee('Attendance Scanner Theme')
        ->assertDontSee('public/ss/')
        ->assertDontSee('🐱')
        ->assertDontSee('⚡')
        ->assertDontSee('📻');

    $this->actingAs($admin)
        ->get('/admin/classroom-scanner-theme')
        ->assertOk()
        ->assertSee('Classroom / Subject Scanner Theme')
        ->assertDontSee('public/ss/')
        ->assertDontSee('🐱')
        ->assertDontSee('⚡')
        ->assertDontSee('📻');
});
