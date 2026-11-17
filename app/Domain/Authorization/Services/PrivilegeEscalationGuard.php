<?php

declare(strict_types=1);

namespace App\Domain\Authorization\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Exceptions\PrivilegeEscalationException;
use App\Models\User;
use Spatie\Permission\Models\Role;

class PrivilegeEscalationGuard
{
    /**
     * Ensure a user cannot assign the super_admin role unless they are already a super_admin.
     *
     * @param  array<string>|string  $rolesToAssign
     */
    public function ensureCannotAssignSuperAdmin(User $actor, array|string $rolesToAssign): void
    {
        $roles = (array) $rolesToAssign;

        if (in_array(RoleEnum::SuperAdmin->value, $roles, true) && ! $actor->isSuperAdmin()) {
            $msg = 'Hanya super_admin yang dapat menetapkan peran super_admin.';
            app(AuditLogger::class)->logAuthorizationFailure('assign_super_admin', $msg, $actor);
            throw new PrivilegeEscalationException($msg);
        }
    }

    /**
     * Ensure an actor cannot assign any role whose hierarchy/order is higher (upper than himself).
     * Order 1 is highest (super_admin), Order 2 is foundation, Order 3 is school_admin, etc.
     *
     * @param  array<int|string>|string  $rolesToAssign
     */
    public function ensureCannotAssignHigherRole(User $actor, array|string $rolesToAssign): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        $roles = (array) $rolesToAssign;
        if (empty($roles)) {
            return;
        }

        $actorHighestOrder = $actor->getHighestRoleOrder();

        // Roles can be passed as IDs (from Filament select relationship) or role names (strings)
        $roleRecords = Role::query()
            ->where(function ($q) use ($roles) {
                $ids = array_filter($roles, fn ($r) => is_numeric($r));
                $names = array_filter($roles, fn ($r) => is_string($r) && ! is_numeric($r));

                if (! empty($ids)) {
                    $q->whereIn('id', $ids);
                }
                if (! empty($names)) {
                    $q->orWhereIn('name', $names);
                }
            })
            ->get();

        foreach ($roleRecords as $roleRecord) {
            $roleOrder = $roleRecord->order ?? 100;
            if ($roleOrder < $actorHighestOrder) {
                $msg = "Anda tidak memiliki wewenang untuk menetapkan peran '{$roleRecord->name}' karena tingkatannya lebih tinggi dari peran Anda sendiri.";
                app(AuditLogger::class)->logAuthorizationFailure('assign_higher_role', $msg, $actor);
                throw new PrivilegeEscalationException($msg);
            }
        }

        // Explicit safeguard for super_admin name if passed as string
        if (in_array(RoleEnum::SuperAdmin->value, $roles, true) && ! $actor->isSuperAdmin()) {
            $msg = 'Hanya super_admin yang dapat menetapkan peran super_admin.';
            app(AuditLogger::class)->logAuthorizationFailure('assign_super_admin', $msg, $actor);
            throw new PrivilegeEscalationException($msg);
        }
    }

    /**
     * Ensure a user cannot grant permissions they do not themselves hold.
     *
     * @param  array<string>  $permissionNames
     */
    public function ensureCannotGrantUnheldPermissions(User $actor, array $permissionNames): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
        $unheld = array_diff($permissionNames, $actorPermissions);

        if (! empty($unheld)) {
            $msg = 'Tidak dapat memberikan izin yang tidak Anda miliki: '.implode(', ', $unheld);
            app(AuditLogger::class)->logAuthorizationFailure('grant_unheld_permissions', $msg, $actor);
            throw new PrivilegeEscalationException($msg);
        }
    }

    /**
     * Ensure an admin cannot remove their own last admin role.
     *
     * @param  array<string>  $newRoles
     */
    public function ensureCannotRemoveOwnLastAdminRole(User $actor, User $target, array $newRoles): void
    {
        if ($actor->id !== $target->id) {
            return;
        }

        $adminRoles = [RoleEnum::SuperAdmin->value, RoleEnum::Foundation->value, RoleEnum::SchoolAdmin->value];
        $actorHasAdmin = false;

        foreach ($adminRoles as $adminRole) {
            if ($actor->hasRole($adminRole) || $actor->role === $adminRole) {
                $actorHasAdmin = true;
                break;
            }
        }

        if (! $actorHasAdmin) {
            return;
        }

        $newHasAdmin = false;
        foreach ($adminRoles as $adminRole) {
            if (in_array($adminRole, $newRoles, true)) {
                $newHasAdmin = true;
                break;
            }
        }

        if (! $newHasAdmin) {
            $msg = 'Anda tidak dapat menghapus peran admin terakhir milik Anda sendiri.';
            app(AuditLogger::class)->logAuthorizationFailure('remove_own_last_admin_role', $msg, $target);
            throw new PrivilegeEscalationException($msg);
        }
    }

    /**
     * Ensure the last active school_admin of a school cannot be removed or suspended.
     *
     * @param  array<string>|null  $newRoles
     */
    public function ensureCannotRemoveOrSuspendLastSchoolAdmin(
        User $target,
        int $schoolId,
        bool $isSuspending = false,
        ?array $newRoles = null
    ): void {
        $isSchoolAdmin = $target->hasRole(RoleEnum::SchoolAdmin->value) || $target->role === RoleEnum::SchoolAdmin->value;

        if (! $isSchoolAdmin) {
            return;
        }

        $otherAdminCount = User::query()
            ->where('school_id', $schoolId)
            ->where('id', '!=', $target->id)
            ->where('is_active', true)
            ->where(function ($q) use ($schoolId) {
                $q->where('role', RoleEnum::SchoolAdmin->value)
                    ->orWhereHas('roles', function ($rq) use ($schoolId) {
                        $rq->where('name', RoleEnum::SchoolAdmin->value)
                            ->where('model_has_roles.school_id', $schoolId);
                    });
            })
            ->count();

        if ($otherAdminCount > 0) {
            return;
        }

        if ($isSuspending) {
            $msg = 'Tidak dapat menonaktifkan school_admin terakhir pada sekolah ini.';
            app(AuditLogger::class)->logAuthorizationFailure('suspend_last_school_admin', $msg, $target);
            throw new PrivilegeEscalationException($msg);
        }

        if ($newRoles !== null && ! in_array(RoleEnum::SchoolAdmin->value, $newRoles, true)) {
            $msg = 'Tidak dapat menghapus peran school_admin terakhir pada sekolah ini.';
            app(AuditLogger::class)->logAuthorizationFailure('remove_last_school_admin_role', $msg, $target);
            throw new PrivilegeEscalationException($msg);
        }
    }
}
