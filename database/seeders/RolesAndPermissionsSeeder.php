<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the initial roles and permissions seeds.
     */
    public function run(): void
    {
        // 1. Run RoleCatalogueSeeder to sync all Shield and custom permissions and create role blueprints
        $this->call(RoleCatalogueSeeder::class);

        // 2. Ensure Global Super Administrator exists (global context: team id = null)
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId(null);
        }

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@platform.test'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password123'),
                'role' => 'super_admin',
                'school_id' => null,
                'locale' => 'id',
                'is_active' => true,
            ]
        );

        if (! $superAdmin->hasRole('super_admin')) {
            $superAdmin->assignRole('super_admin');
        }

        // 3. Ensure Default School exists if none yet created
        $school = School::first();
        if (! $school) {
            $school = School::create([
                'name' => 'SMP Negeri 1 Surabaya',
                'code' => 'SMPN1SBY',
                'timezone' => 'Asia/Jakarta',
                'locale' => 'id',
                'rfid_pepper' => 'schoolabsen-rfid-pepper-demo',
                'settings' => [
                    'checkin_start' => '06:00',
                    'checkin_cutoff' => '07:00',
                    'checkin_end' => '08:00',
                    'checkout_start' => '14:00',
                    'checkout_end' => '17:00',
                    'grace_period_minutes' => 5,
                ],
                'is_active' => true,
            ]);

            // Seed roles for this newly created school
            (new RoleCatalogueSeeder)->seedSchoolRoles($school->id);
        }

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($school->id);
        }

        // 4. Initial School Administrator
        $schoolAdmin = User::firstOrCreate(
            ['email' => 'admin@school.sch.id'],
            [
                'name' => 'Kepala Tata Usaha',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => 'school_admin',
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($schoolAdmin->school_id === null) {
            $schoolAdmin->update(['school_id' => $school->id]);
        }
        if (! $schoolAdmin->hasRole('school_admin')) {
            $schoolAdmin->assignRole('school_admin');
        }

        // 5. Initial Staff User (Tata Usaha & Presensi)
        $tuStaff = User::firstOrCreate(
            ['email' => 'tu@school.sch.id'],
            [
                'name' => 'Staf Tata Usaha & Presensi',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => 'staff',
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($tuStaff->school_id === null) {
            $tuStaff->update(['school_id' => $school->id]);
        }
        if ($tuStaff->role !== 'staff') {
            $tuStaff->update(['role' => 'staff']);
        }
        if (! $tuStaff->hasRole('staff')) {
            $tuStaff->assignRole('staff');
        }

        // 6. Initial Teacher User & Linked Person ("Wali Kelas")
        $teacherUser = User::firstOrCreate(
            ['email' => 'guru@school.sch.id'],
            [
                'name' => 'Dra. Endang Purwanti, M.Pd',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => 'homeroom_teacher',
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($teacherUser->school_id === null) {
            $teacherUser->update(['school_id' => $school->id]);
        }
        if (! $teacherUser->hasRole('homeroom_teacher')) {
            $teacherUser->assignRole('homeroom_teacher');
        }

        $teacherPerson = Person::firstOrCreate(
            ['school_id' => $school->id, 'identifier_number' => 'NIP-198001012005012001'],
            [
                'name' => 'Dra. Endang Purwanti, M.Pd',
                'nickname' => 'Bu Endang',
                'type' => 'teacher',
                'gender' => 'female',
                'status' => 'active',
                'email' => 'guru@school.sch.id',
                'phone' => '081234567891',
                'user_id' => $teacherUser->id,
            ]
        );
        if ($teacherPerson->user_id !== $teacherUser->id) {
            $teacherPerson->update(['user_id' => $teacherUser->id]);
        }

        // 7. Initial Staff User & Linked Person
        $staffUser = User::firstOrCreate(
            ['email' => 'staf@school.sch.id'],
            [
                'name' => 'Hendra Setiawan, A.Md',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => 'staff',
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($staffUser->school_id === null) {
            $staffUser->update(['school_id' => $school->id]);
        }
        if (! $staffUser->hasRole('staff')) {
            $staffUser->assignRole('staff');
        }

        $staffPerson = Person::firstOrCreate(
            ['school_id' => $school->id, 'identifier_number' => 'PEG-202001001'],
            [
                'name' => 'Hendra Setiawan, A.Md',
                'nickname' => 'Pak Hendra',
                'type' => 'staff',
                'gender' => 'male',
                'status' => 'active',
                'email' => 'staf@school.sch.id',
                'phone' => '081234567892',
                'user_id' => $staffUser->id,
            ]
        );
        if ($staffPerson->user_id !== $staffUser->id) {
            $staffPerson->update(['user_id' => $staffUser->id]);
        }

        // 8. Initial Operator User (Staff role)
        $operatorUser = User::firstOrCreate(
            ['email' => 'operator@school.sch.id'],
            [
                'name' => 'Operator Gerbang Utama',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => 'staff',
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($operatorUser->school_id === null) {
            $operatorUser->update(['school_id' => $school->id]);
        }
        if ($operatorUser->role !== 'staff') {
            $operatorUser->update(['role' => 'staff']);
        }
        if (! $operatorUser->hasRole('staff')) {
            $operatorUser->assignRole('staff');
        }

        // 9. Consolidate any legacy roles for existing users in this school
        User::whereIn('role', ['attendance_admin', 'gate_operator', 'operator_presensi', 'tu'])
            ->update(['role' => 'staff']);

        User::where('role', 'subject_teacher')
            ->update(['role' => 'homeroom_teacher']);

        // 10. Automatically link any existing unlinked teachers & staff to user accounts
        Person::whereIn('type', ['teacher', 'staff'])
            ->whereNull('user_id')
            ->each(function (Person $person): void {
                $person->ensureUserAccount();
            });
    }
}
