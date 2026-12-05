<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\Semester;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class ProductionSetupSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Bootstrap essential production platform data without demo/dummy records.
     *
     * Optional environment variables:
     * - SEED_SUPER_ADMIN_EMAIL / SEED_SUPER_ADMIN_NAME / SEED_SUPER_ADMIN_PASSWORD
     * - SEED_FOUNDATION_EMAIL / SEED_FOUNDATION_NAME / SEED_FOUNDATION_PASSWORD
     * - SEED_SCHOOL_CODE / SEED_SCHOOL_NAME / SEED_SCHOOL_TIMEZONE / SEED_SCHOOL_LOCALE
     * - SEED_SCHOOL_ADMIN_EMAIL / SEED_SCHOOL_ADMIN_NAME / SEED_SCHOOL_ADMIN_PASSWORD
     */
    public function run(): void
    {
        // 1. Sync Shield + ApiPermission catalogue and system role blueprints
        $this->call(RoleCatalogueSeeder::class);

        // 2. Ensure singleton login appearance setting exists
        $this->call(LoginAppearanceSeeder::class);

        // 3. Ensure at least one global super_admin account exists
        $this->ensureSuperAdmin();

        // 4. Optionally provision a global foundation account when explicitly configured
        $this->ensureOptionalFoundationUser();

        // 5. Optionally provision an initial school tenant when explicitly configured
        $this->ensureOptionalInitialSchool();

        // 6. Clear Spatie permission cache so new permissions/roles apply immediately
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function ensureSuperAdmin(): void
    {
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId(null);
        }

        $existing = User::query()
            ->where('role', RoleEnum::SuperAdmin->value)
            ->first();

        if ($existing) {
            if (! $existing->hasRole(RoleEnum::SuperAdmin->value)) {
                $existing->assignRole(RoleEnum::SuperAdmin->value);
            }

            return;
        }

        $email = $this->readConfigOrEnv('super_admin_email', 'SEED_SUPER_ADMIN_EMAIL') ?? 'superadmin@schoolabsen.local';
        $name = $this->readConfigOrEnv('super_admin_name', 'SEED_SUPER_ADMIN_NAME') ?? 'Platform Super Administrator';
        $configuredPassword = $this->readConfigOrEnv('super_admin_password', 'SEED_SUPER_ADMIN_PASSWORD');
        $generatedPassword = $configuredPassword === null ? Str::password(20) : null;
        $rawPassword = $configuredPassword ?? $generatedPassword;

        $superAdmin = User::firstOrCreate(
            ['email' => $email],
            [
                'school_id' => null,
                'name' => $name,
                'password' => Hash::make($rawPassword),
                'role' => RoleEnum::SuperAdmin->value,
                'locale' => 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $superAdmin->hasRole(RoleEnum::SuperAdmin->value)) {
            $superAdmin->assignRole(RoleEnum::SuperAdmin->value);
        }

        if ($this->command) {
            $this->command->info("Super Admin ready: {$superAdmin->email}");
            if ($generatedPassword !== null) {
                $this->command->warn("Generated Super Admin password (save & rotate after login): {$generatedPassword}");
            }
        }
    }

    private function ensureOptionalFoundationUser(): void
    {
        $email = $this->readConfigOrEnv('foundation_email', 'SEED_FOUNDATION_EMAIL');
        if ($email === null) {
            return;
        }

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId(null);
        }

        if (User::where('email', $email)->exists()) {
            return;
        }

        $name = $this->readConfigOrEnv('foundation_name', 'SEED_FOUNDATION_NAME') ?? 'Pengurus Yayasan';
        $configuredPassword = $this->readConfigOrEnv('foundation_password', 'SEED_FOUNDATION_PASSWORD');
        $generatedPassword = $configuredPassword === null ? Str::password(20) : null;
        $rawPassword = $configuredPassword ?? $generatedPassword;

        $foundation = User::create([
            'school_id' => null,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($rawPassword),
            'role' => RoleEnum::Foundation->value,
            'locale' => 'id',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $foundation->assignRole(RoleEnum::Foundation->value);

        if ($this->command) {
            $this->command->info("Foundation user created: {$foundation->email}");
            if ($generatedPassword !== null) {
                $this->command->warn("Generated Foundation password (save & rotate after login): {$generatedPassword}");
            }
        }
    }

    private function ensureOptionalInitialSchool(): void
    {
        $code = $this->readConfigOrEnv('school_code', 'SEED_SCHOOL_CODE');
        $name = $this->readConfigOrEnv('school_name', 'SEED_SCHOOL_NAME');

        if ($code === null || $name === null) {
            return;
        }

        $normalizedCode = strtoupper($code);
        if (School::where('code', $normalizedCode)->exists()) {
            return;
        }

        $timezone = $this->readConfigOrEnv('school_timezone', 'SEED_SCHOOL_TIMEZONE') ?? 'Asia/Jakarta';
        $locale = $this->readConfigOrEnv('school_locale', 'SEED_SCHOOL_LOCALE') ?? 'id';

        $school = School::create([
            'code' => $normalizedCode,
            'name' => $name,
            'timezone' => in_array($timezone, ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true) ? $timezone : 'Asia/Jakarta',
            'locale' => in_array($locale, ['id', 'en'], true) ? $locale : 'id',
            'rfid_pepper' => bin2hex(random_bytes(16)),
            'is_active' => true,
            'settings' => [
                'debounce_minutes' => 5,
                'checkin_cutoff' => '07:00:00',
                'checkout_cutoff' => '18:00:00',
                'late_grace_period_minutes' => 0,
                'clock_drift_threshold_seconds' => 120,
                'reader_profile' => 'standard_hex',
                'scanner_theme' => 'playful',
                'classroom_scanner_theme' => 'playful',
                'tone' => 'warm',
                'arrival_emojis_enabled' => true,
                'notify_guardian_card_status' => true,
            ],
        ]);

        (new RoleCatalogueSeeder)->seedSchoolRoles($school->id);

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school->id);
        }

        $yearStart = now($school->timezone)->month >= 7 ? now($school->timezone)->year : now($school->timezone)->year - 1;
        $yearEnd = $yearStart + 1;

        $academicYear = AcademicYear::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'name' => "{$yearStart}/{$yearEnd}",
            'start_date' => "{$yearStart}-07-01",
            'end_date' => "{$yearEnd}-06-30",
            'is_active' => true,
        ]);

        Semester::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'academic_year_id' => $academicYear->id,
            'order' => 1,
            'name' => 'Semester Ganjil',
            'start_date' => "{$yearStart}-07-01",
            'end_date' => "{$yearStart}-12-20",
            'is_active' => true,
        ]);

        for ($day = 1; $day <= 5; $day++) {
            Schedule::withoutSchoolScope()->create([
                'school_id' => $school->id,
                'name' => 'Jadwal Reguler',
                'day_of_week' => $day,
                'checkin_start' => '06:00:00',
                'checkin_cutoff' => '07:00:00',
                'checkin_end' => '08:00:00',
                'checkout_start' => $day === 5 ? '11:30:00' : '14:00:00',
                'checkout_end' => '17:00:00',
                'is_active' => true,
            ]);
        }

        $adminEmail = $this->readConfigOrEnv('school_admin_email', 'SEED_SCHOOL_ADMIN_EMAIL') ?? 'admin.'.strtolower($normalizedCode).'@schoolabsen.local';
        $adminName = $this->readConfigOrEnv('school_admin_name', 'SEED_SCHOOL_ADMIN_NAME') ?? "Admin {$name}";
        $configuredAdminPass = $this->readConfigOrEnv('school_admin_password', 'SEED_SCHOOL_ADMIN_PASSWORD');
        $generatedAdminPass = $configuredAdminPass === null ? Str::password(20) : null;
        $rawAdminPass = $configuredAdminPass ?? $generatedAdminPass;

        $schoolAdmin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'school_id' => $school->id,
                'name' => $adminName,
                'password' => Hash::make($rawAdminPass),
                'role' => RoleEnum::SchoolAdmin->value,
                'locale' => $school->locale,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $schoolAdmin->hasRole(RoleEnum::SchoolAdmin->value)) {
            $schoolAdmin->assignRole(RoleEnum::SchoolAdmin->value);
        }

        if ($this->command) {
            $this->command->info("School provisioned: {$school->name} ({$school->code}) | Admin: {$schoolAdmin->email}");
            if ($generatedAdminPass !== null) {
                $this->command->warn("Generated School Admin password (save & rotate after login): {$generatedAdminPass}");
            }
        }
    }

    private function readConfigOrEnv(string $configKey, string $envKey): ?string
    {
        $val = config("app.seed.{$configKey}");
        if (! is_string($val) || trim($val) === '') {
            $fallback = getenv($envKey);
            $val = is_string($fallback) ? $fallback : null;
        }

        if (! is_string($val) || trim($val) === '') {
            return null;
        }

        return trim($val);
    }
}
