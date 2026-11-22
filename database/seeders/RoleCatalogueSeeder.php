<?php

namespace Database\Seeders;

use App\Domain\Authorization\Enums\ApiPermission;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Tenancy\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleCatalogueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(?int $schoolId = null): void
    {
        // 0. Ensure permissions are in sync first
        Artisan::call('permissions:sync');

        // 1. Seed global super_admin platform role (school_id = null)
        $superAdminRole = Role::firstOrCreate(
            ['name' => RoleEnum::SuperAdmin->value, 'guard_name' => 'web', 'school_id' => null],
            ['is_system' => true, 'description' => 'Platform Super Administrator with global governance capabilities', 'order' => RoleEnum::SuperAdmin->order()]
        );
        $superAdminRole->order = RoleEnum::SuperAdmin->order();
        $superAdminRole->save();
        $superAdminRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        // 2. Seed global foundation platform role (school_id = null, order 2)
        $foundationRole = Role::firstOrCreate(
            ['name' => RoleEnum::Foundation->value, 'guard_name' => 'web', 'school_id' => null],
            ['is_system' => true, 'description' => 'Pengurus Yayasan dengan hak pemantauan seluruh unit sekolah', 'order' => RoleEnum::Foundation->order()]
        );
        $foundationRole->order = RoleEnum::Foundation->order();
        $foundationRole->save();
        $foundationPermissions = Permission::where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'like', 'View%')
                    ->orWhere('name', 'like', '%.view%')
                    ->orWhere('name', 'like', '%report%')
                    ->orWhere('name', 'like', '%attendance%')
                    ->orWhere('name', 'like', '%anomaly%');
            })
            ->where('name', '!=', 'role.manage_system')
            ->pluck('name')
            ->toArray();
        $foundationRole->syncPermissions($foundationPermissions);

        // 3. Determine target schools
        $schools = $schoolId !== null
            ? School::where('id', $schoolId)->get()
            : School::all();

        foreach ($schools as $school) {
            $this->seedSchoolRoles($school->id);
        }
    }

    /**
     * Seed default tenant roles for a specific school.
     */
    public function seedSchoolRoles(int $schoolId): void
    {
        // Set Spatie permission team context for this school
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($schoolId);
        }

        // Role: school_admin (order 3)
        $schoolAdmin = Role::firstOrCreate(
            ['name' => RoleEnum::SchoolAdmin->value, 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Administrator Sekolah dengan kendali penuh atas data dan operasional sekolah', 'order' => RoleEnum::SchoolAdmin->order()]
        );
        $schoolAdmin->order = RoleEnum::SchoolAdmin->order();
        $schoolAdmin->save();
        $schoolAdminPermissions = Permission::where('guard_name', 'web')
            ->where('name', '!=', 'role.manage_system')
            ->whereNotIn('name', ['View:LoginAppearance', 'View:IndexLoginAppearance'])
            ->where(function ($q) {
                $q->where('name', 'not like', '%:School')
                    ->orWhere('name', 'View:SchoolSettings');
            })
            ->pluck('name')
            ->toArray();
        $schoolAdmin->syncPermissions($schoolAdminPermissions);

        // Role: staff (order 4)
        $staff = Role::firstOrCreate(
            ['name' => RoleEnum::Staff->value, 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Staf Tata Usaha, Admin Presensi & Operator Gerbang menangani operasional kartu RFID, kiosk, dan presensi', 'order' => RoleEnum::Staff->order()]
        );
        $staff->order = RoleEnum::Staff->order();
        $staff->save();
        $staffCardPermissions = [
            ApiPermission::IdentifierAssign->value,
            ApiPermission::IdentifierReplace->value,
            ApiPermission::IdentifierBlock->value,
            ApiPermission::IdentifierReinstate->value,
            ApiPermission::IdentifierRetire->value,
            ApiPermission::IdentifierRapidEnrol->value,
            ApiPermission::IdentifierImport->value,
            ApiPermission::IdentifierLookupOwner->value,
            ApiPermission::ApiOperatorManualMark->value,
            ApiPermission::ApiOperatorRegisterCard->value,
            ApiPermission::ApiStaffSelfView->value,
            ApiPermission::ApiMeView->value,
            ApiPermission::ApiMePreferencesUpdate->value,
        ];
        $staffResourcePerms = Permission::where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'like', '%attendance%')
                    ->orWhere('name', 'like', '%leave%')
                    ->orWhere('name', 'like', '%student%')
                    ->orWhere('name', 'like', '%person%')
                    ->orWhere('name', 'like', '%device%')
                    ->orWhere('name', 'like', '%card%')
                    ->orWhere('name', 'like', '%rapid%')
                    ->orWhere('name', 'like', '%enrol%')
                    ->orWhere('name', 'like', '%anomaly%');
            })
            ->pluck('name')
            ->toArray();
        $staff->syncPermissions(array_unique(array_merge($staffCardPermissions, $staffResourcePerms)));

        // Role: homeroom_teacher (order 5)
        $homeroomTeacher = Role::firstOrCreate(
            ['name' => RoleEnum::HomeroomTeacher->value, 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Wali Kelas (Guru & Wali Kelas) mengelola presensi kelas, sesi mengajar, dan persetujuan izin', 'order' => RoleEnum::HomeroomTeacher->order()]
        );
        $homeroomTeacher->order = RoleEnum::HomeroomTeacher->order();
        $homeroomTeacher->save();
        $homeroomTeacherPermissions = array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiTeacherRollcallView->value,
                ApiPermission::ApiTeacherRollcallRecord->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ]
        );
        $teacherResourcePerms = Permission::where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'like', '%timetable%')
                    ->orWhere('name', 'like', '%attendance%')
                    ->orWhere('name', 'like', '%leave%');
            })
            ->pluck('name')
            ->toArray();
        $homeroomTeacher->syncPermissions(array_unique(array_merge($homeroomTeacherPermissions, $teacherResourcePerms)));

        // Role: guardian (order 6)
        $guardian = Role::firstOrCreate(
            ['name' => RoleEnum::Guardian->value, 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Orang Tua / Wali Siswa pemantau presensi dan pengajuan izin anak', 'order' => RoleEnum::Guardian->order()]
        );
        $guardian->order = RoleEnum::Guardian->order();
        $guardian->save();
        $guardian->syncPermissions(array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiParentChildrenView->value,
                ApiPermission::ApiParentLeaveCreate->value,
                ApiPermission::ApiParentCardsView->value,
                ApiPermission::ApiParentCardsReport->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ]
        ));

        // Sync legacy roles to consolidated permissions if they exist in this school
        $legacyAttendanceAdmin = Role::where('school_id', $schoolId)->where('name', 'attendance_admin')->first();
        if ($legacyAttendanceAdmin) {
            $legacyAttendanceAdmin->syncPermissions($staff->permissions);
        }
        $legacyGateOperator = Role::where('school_id', $schoolId)->where('name', 'gate_operator')->first();
        if ($legacyGateOperator) {
            $legacyGateOperator->syncPermissions($staff->permissions);
        }
        $legacySubjectTeacher = Role::where('school_id', $schoolId)->where('name', 'subject_teacher')->first();
        if ($legacySubjectTeacher) {
            $legacySubjectTeacher->syncPermissions($homeroomTeacher->permissions);
        }
    }

    /**
     * Get default permissions for a system role.
     *
     * @return array<string>
     */
    public static function getDefaultPermissionsForRole(string $roleName): array
    {
        return match ($roleName) {
            RoleEnum::SuperAdmin->value => Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            RoleEnum::Foundation->value => Permission::where('guard_name', 'web')
                ->where(function ($q) {
                    $q->where('name', 'like', 'View%')
                        ->orWhere('name', 'like', '%.view%')
                        ->orWhere('name', 'like', '%report%')
                        ->orWhere('name', 'like', '%attendance%')
                        ->orWhere('name', 'like', '%anomaly%');
                })
                ->where('name', '!=', 'role.manage_system')
                ->pluck('name')
                ->toArray(),
            RoleEnum::SchoolAdmin->value => Permission::where('guard_name', 'web')
                ->where('name', '!=', 'role.manage_system')
                ->whereNotIn('name', ['View:LoginAppearance', 'View:IndexLoginAppearance'])
                ->pluck('name')
                ->toArray(),
            RoleEnum::Staff->value, 'attendance_admin', 'gate_operator', 'operator_presensi', 'operator' => array_unique(array_merge([
                ApiPermission::IdentifierAssign->value,
                ApiPermission::IdentifierReplace->value,
                ApiPermission::IdentifierBlock->value,
                ApiPermission::IdentifierReinstate->value,
                ApiPermission::IdentifierRetire->value,
                ApiPermission::IdentifierRapidEnrol->value,
                ApiPermission::IdentifierImport->value,
                ApiPermission::IdentifierLookupOwner->value,
                ApiPermission::ApiOperatorManualMark->value,
                ApiPermission::ApiOperatorRegisterCard->value,
                ApiPermission::ApiStaffSelfView->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ], Permission::where('guard_name', 'web')
                ->where(function ($q) {
                    $q->where('name', 'like', '%attendance%')
                        ->orWhere('name', 'like', '%leave%')
                        ->orWhere('name', 'like', '%student%')
                        ->orWhere('name', 'like', '%person%')
                        ->orWhere('name', 'like', '%device%')
                        ->orWhere('name', 'like', '%card%')
                        ->orWhere('name', 'like', '%anomaly%');
                })
                ->pluck('name')
                ->toArray())),
            RoleEnum::HomeroomTeacher->value, 'subject_teacher', 'wali_kelas', 'teacher' => array_unique(array_merge([
                ApiPermission::ApiTeacherRollcallView->value,
                ApiPermission::ApiTeacherRollcallRecord->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ], Permission::where('guard_name', 'web')
                ->where(function ($q) {
                    $q->where('name', 'like', '%timetable%')
                        ->orWhere('name', 'like', '%attendance%')
                        ->orWhere('name', 'like', '%leave%');
                })
                ->pluck('name')
                ->toArray())),
            RoleEnum::Guardian->value => [
                ApiPermission::ApiParentChildrenView->value,
                ApiPermission::ApiParentLeaveCreate->value,
                ApiPermission::ApiParentCardsView->value,
                ApiPermission::ApiParentCardsReport->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ],
            default => [],
        };
    }
}
