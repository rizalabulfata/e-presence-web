<?php

namespace Database\Seeders;

use App\Domain\Authorization\Enums\ApiPermission;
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
            ['name' => 'super_admin', 'guard_name' => 'web', 'school_id' => null],
            ['is_system' => true, 'description' => 'Platform Super Administrator with global governance capabilities']
        );
        $superAdminRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        // 2. Determine target schools
        $schools = $schoolId !== null
            ? School::where('id', $schoolId)->get()
            : School::all();

        foreach ($schools as $school) {
            $this->seedSchoolRoles($school->id);
        }
    }

    /**
     * Seed 7 default tenant roles for a specific school.
     */
    public function seedSchoolRoles(int $schoolId): void
    {
        // Set Spatie permission team context for this school
        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($schoolId);
        }

        // Role 1: school_admin
        $schoolAdmin = Role::firstOrCreate(
            ['name' => 'school_admin', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'School Administrator with full control over the school tenant']
        );
        $schoolAdminPermissions = Permission::where('guard_name', 'web')
            ->where('name', '!=', 'role.manage_system')
            ->pluck('name')
            ->toArray();
        $schoolAdmin->syncPermissions($schoolAdminPermissions);

        // Role 2: attendance_admin
        $attendanceAdmin = Role::firstOrCreate(
            ['name' => 'attendance_admin', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Tata Usaha / Attendance Administrator handling operational attendance, cards, and reports']
        );
        $attendanceAdminPermissions = [
            ApiPermission::IdentifierAssign->value,
            ApiPermission::IdentifierReplace->value,
            ApiPermission::IdentifierBlock->value,
            ApiPermission::IdentifierReinstate->value,
            ApiPermission::IdentifierRetire->value,
            ApiPermission::IdentifierRapidEnrol->value,
            ApiPermission::IdentifierImport->value,
            ApiPermission::IdentifierLookupOwner->value,
            ApiPermission::ApiMeView->value,
            ApiPermission::ApiMePreferencesUpdate->value,
        ];
        // Merge with existing attendance/student resource permissions
        $resourcePerms = Permission::where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'like', '%attendance%')
                    ->orWhere('name', 'like', '%leave%')
                    ->orWhere('name', 'like', '%student%')
                    ->orWhere('name', 'like', '%person%')
                    ->orWhere('name', 'like', '%device%');
            })
            ->pluck('name')
            ->toArray();
        $attendanceAdmin->syncPermissions(array_unique(array_merge($attendanceAdminPermissions, $resourcePerms)));

        // Role 3: homeroom_teacher
        $homeroomTeacher = Role::firstOrCreate(
            ['name' => 'homeroom_teacher', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Wali Kelas managing class attendance and leave approvals within own class scope']
        );
        $homeroomTeacher->syncPermissions(array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiTeacherRollcallView->value,
                ApiPermission::ApiTeacherRollcallRecord->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ]
        ));

        // Role 4: subject_teacher
        $subjectTeacher = Role::firstOrCreate(
            ['name' => 'subject_teacher', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Guru Mata Pelajaran recording classroom hourly session roll call']
        );
        $subjectTeacher->syncPermissions(array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiTeacherRollcallView->value,
                ApiPermission::ApiTeacherRollcallRecord->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ]
        ));

        // Role 5: gate_operator
        $gateOperator = Role::firstOrCreate(
            ['name' => 'gate_operator', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Operator Gerbang managing gate attendance kiosk operations']
        );
        $gateOperator->syncPermissions(array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiOperatorManualMark->value,
                ApiPermission::ApiOperatorRegisterCard->value,
                ApiPermission::ApiMeView->value,
            ]
        ));

        // Role 6: staff
        $staff = Role::firstOrCreate(
            ['name' => 'staff', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Tenaga Pendidik dan Kependidikan dengan akses presensi mandiri']
        );
        $staff->syncPermissions(array_intersect(
            Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            [
                ApiPermission::ApiStaffSelfView->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ]
        ));

        // Role 7: guardian
        $guardian = Role::firstOrCreate(
            ['name' => 'guardian', 'guard_name' => 'web', 'school_id' => $schoolId],
            ['is_system' => true, 'description' => 'Orang Tua / Wali Siswa pemantau presensi dan pengajuan izin anak']
        );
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
    }

    /**
     * Get default permissions for a system role.
     *
     * @return array<string>
     */
    public static function getDefaultPermissionsForRole(string $roleName): array
    {
        return match ($roleName) {
            'super_admin' => Permission::where('guard_name', 'web')->pluck('name')->toArray(),
            'school_admin' => Permission::where('guard_name', 'web')->where('name', '!=', 'role.manage_system')->pluck('name')->toArray(),
            'attendance_admin' => array_unique(array_merge([
                ApiPermission::IdentifierAssign->value,
                ApiPermission::IdentifierReplace->value,
                ApiPermission::IdentifierBlock->value,
                ApiPermission::IdentifierReinstate->value,
                ApiPermission::IdentifierRetire->value,
                ApiPermission::IdentifierRapidEnrol->value,
                ApiPermission::IdentifierImport->value,
                ApiPermission::IdentifierLookupOwner->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ], Permission::where('guard_name', 'web')
                ->where(function ($q) {
                    $q->where('name', 'like', '%attendance%')
                        ->orWhere('name', 'like', '%leave%')
                        ->orWhere('name', 'like', '%student%')
                        ->orWhere('name', 'like', '%person%')
                        ->orWhere('name', 'like', '%device%');
                })
                ->pluck('name')
                ->toArray())),
            'homeroom_teacher', 'subject_teacher' => [
                ApiPermission::ApiTeacherRollcallView->value,
                ApiPermission::ApiTeacherRollcallRecord->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ],
            'gate_operator' => [
                ApiPermission::ApiOperatorManualMark->value,
                ApiPermission::ApiOperatorRegisterCard->value,
                ApiPermission::ApiMeView->value,
            ],
            'staff' => [
                ApiPermission::ApiStaffSelfView->value,
                ApiPermission::ApiMeView->value,
                ApiPermission::ApiMePreferencesUpdate->value,
            ],
            'guardian' => [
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
