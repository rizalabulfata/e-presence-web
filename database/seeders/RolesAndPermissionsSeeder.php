<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Authorization\Enums\RoleEnum;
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
                'role' => RoleEnum::SuperAdmin->value,
                'school_id' => null,
                'locale' => 'id',
                'is_active' => true,
            ]
        );

        if (! $superAdmin->hasRole(RoleEnum::SuperAdmin->value)) {
            $superAdmin->assignRole(RoleEnum::SuperAdmin->value);
        }

        // Global Foundation user
        $foundationUser = User::firstOrCreate(
            ['email' => 'yayasan@platform.test'],
            [
                'name' => 'Pengurus Yayasan',
                'password' => Hash::make('password123'),
                'role' => RoleEnum::Foundation->value,
                'school_id' => null,
                'locale' => 'id',
                'is_active' => true,
            ]
        );

        if (! $foundationUser->hasRole(RoleEnum::Foundation->value)) {
            $foundationUser->assignRole(RoleEnum::Foundation->value);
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
                'role' => RoleEnum::SchoolAdmin->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($schoolAdmin->school_id === null) {
            $schoolAdmin->update(['school_id' => $school->id]);
        }
        if (! $schoolAdmin->hasRole(RoleEnum::SchoolAdmin->value)) {
            $schoolAdmin->assignRole(RoleEnum::SchoolAdmin->value);
        }

        // 5. Initial Staff User (Tata Usaha & Presensi)
        $tuStaff = User::firstOrCreate(
            ['email' => 'tu@school.sch.id'],
            [
                'name' => 'Staf Tata Usaha & Presensi',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => RoleEnum::Staff->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($tuStaff->school_id === null) {
            $tuStaff->update(['school_id' => $school->id]);
        }
        if ($tuStaff->role !== RoleEnum::Staff->value) {
            $tuStaff->update(['role' => RoleEnum::Staff->value]);
        }
        if (! $tuStaff->hasRole(RoleEnum::Staff->value)) {
            $tuStaff->assignRole(RoleEnum::Staff->value);
        }

        // 6. Initial Teacher User & Linked Person ("Wali Kelas")
        $teacherUser = User::firstOrCreate(
            ['email' => 'guru@school.sch.id'],
            [
                'name' => 'Dra. Endang Purwanti, M.Pd',
                'password' => Hash::make('password123'),
                'school_id' => $school->id,
                'role' => RoleEnum::HomeroomTeacher->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($teacherUser->school_id === null) {
            $teacherUser->update(['school_id' => $school->id]);
        }
        if (! $teacherUser->hasRole(RoleEnum::HomeroomTeacher->value)) {
            $teacherUser->assignRole(RoleEnum::HomeroomTeacher->value);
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
                'role' => RoleEnum::Staff->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($staffUser->school_id === null) {
            $staffUser->update(['school_id' => $school->id]);
        }
        if (! $staffUser->hasRole(RoleEnum::Staff->value)) {
            $staffUser->assignRole(RoleEnum::Staff->value);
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
                'role' => RoleEnum::Staff->value,
                'locale' => 'id',
                'is_active' => true,
            ]
        );
        if ($operatorUser->school_id === null) {
            $operatorUser->update(['school_id' => $school->id]);
        }
        if ($operatorUser->role !== RoleEnum::Staff->value) {
            $operatorUser->update(['role' => RoleEnum::Staff->value]);
        }
        if (! $operatorUser->hasRole(RoleEnum::Staff->value)) {
            $operatorUser->assignRole(RoleEnum::Staff->value);
        }

        // 9. Consolidate any legacy roles for existing users in this school
        User::whereIn('role', ['attendance_admin', 'gate_operator', 'operator_presensi', 'tu', 'operator'])
            ->update(['role' => RoleEnum::Staff->value]);

        User::whereIn('role', ['subject_teacher', 'wali_kelas', 'teacher'])
            ->update(['role' => RoleEnum::HomeroomTeacher->value]);

        // 10. Automatically link any existing unlinked teachers & staff to user accounts
        Person::whereIn('type', ['teacher', 'staff'])
            ->whereNull('user_id')
            ->each(function (Person $person): void {
                $person->ensureUserAccount();
            });
    }
}
