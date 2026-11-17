<?php

namespace App\Console\Commands;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Database\Seeders\RoleCatalogueSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProvisionSchoolCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school:provision 
                            {code : Unique school identifier code, e.g. SMPN2SBY}
                            {name : Full name of the school}
                            {--admin-email= : Email address for the initial school admin}
                            {--admin-name= : Full name for the initial school admin}
                            {--admin-password= : Password for the initial admin}
                            {--timezone=Asia/Jakarta : School timezone}
                            {--academic-year=2026/2027 : Initial academic year}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision a new school tenant with default admin, academic year, and schedules (P4-TEN-04)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $code = strtoupper(trim($this->argument('code')));
        $name = trim($this->argument('name'));
        $timezone = $this->option('timezone') ?: 'Asia/Jakarta';
        $academicYearName = $this->option('academic-year') ?: '2026/2027';

        if (School::where('code', $code)->exists()) {
            $this->error("Sekolah dengan kode '{$code}' sudah terdaftar.");

            return Command::FAILURE;
        }

        $this->info("Memulai proses provisioning untuk: {$name} [{$code}]...");

        // 1. Create School Record
        $school = School::create([
            'code' => $code,
            'name' => $name,
            'timezone' => $timezone,
            'locale' => 'id',
            'rfid_pepper' => bin2hex(random_bytes(16)),
            'is_active' => true,
            'settings' => [
                'debounce_minutes' => 5,
                'checkin_cutoff' => '07:00:00',
                'checkout_cutoff' => '18:00:00',
                'late_grace_period_minutes' => 0,
                'clock_drift_threshold_seconds' => 120,
            ],
        ]);

        // 2. Create Initial School Admin
        $adminEmail = $this->option('admin-email') ?: 'admin.'.strtolower($code).'@schoolabsen.local';
        $adminName = $this->option('admin-name') ?: "Admin {$name}";
        $rawPassword = $this->option('admin-password') ?: Str::password(12);

        $admin = User::create([
            'school_id' => $school->id,
            'name' => $adminName,
            'email' => $adminEmail,
            'password' => Hash::make($rawPassword),
            'role' => RoleEnum::SchoolAdmin->value,
            'is_active' => true,
        ]);

        // 3. Create Default Academic Year
        $academicYear = AcademicYear::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'name' => $academicYearName,
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        // 4. Create Default Weekly Schedules (Monday to Friday: 1 to 5)
        for ($day = 1; $day <= 5; $day++) {
            Schedule::withoutSchoolScope()->create([
                'school_id' => $school->id,
                'name' => 'Jadwal Reguler Harian',
                'day_of_week' => $day,
                'checkin_start' => '06:00:00',
                'checkin_cutoff' => '07:00:00',
                'checkin_end' => '12:00:00',
                'checkout_start' => '14:00:00',
                'checkout_end' => '18:00:00',
                'is_active' => true,
            ]);
        }

        // 5. Ensure system permissions are synchronized
        Artisan::call('permissions:sync');

        // 6. Seed Default Role Catalogue and assign school_admin to initial admin
        (new RoleCatalogueSeeder)->seedSchoolRoles($school->id);
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school->id);
        }
        $admin->assignRole(RoleEnum::SchoolAdmin->value);

        $this->newLine();
        $this->info("✓ Sekolah '{$name}' berhasil diprovisi!");
        $this->table(['Key', 'Nilai'], [
            ['School ID', $school->id],
            ['Kode Sekolah', $school->code],
            ['Timezone', $school->timezone],
            ['Admin Email', $admin->email],
            ['Admin Password', $rawPassword],
            ['Tahun Ajaran', $academicYear->name],
            ['Status', 'Aktif'],
        ]);

        return Command::SUCCESS;
    }
}
