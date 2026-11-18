<?php

declare(strict_types=1);

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\LoginAppearance\Models\LoginAppearanceSetting;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class AuditLogger
{
    /**
     * Record an audit log entry.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $event,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $schoolId = null
    ): AuditLog {
        $actor = auth()->user();
        $schoolId ??= app(CurrentSchool::class)->get() ?? $actor?->school_id ?? 0;

        return AuditLog::create([
            'school_id' => $schoolId,
            'user_id' => $actor?->id,
            'event' => $event,
            'auditable_type' => $auditable ? get_class($auditable) : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Log role lifecycle events (created, updated, deleted).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function logRoleEvent(string $event, Role $role, ?array $oldValues = null, ?array $newValues = null): void
    {
        $this->log(
            event: "role.{$event}",
            auditable: $role,
            oldValues: $oldValues,
            newValues: $newValues,
            schoolId: $role->school_id
        );
    }

    /**
     * Log login appearance changes.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function logLoginAppearanceChange(LoginAppearanceSetting $setting, array $oldValues, array $newValues): void
    {
        $this->log(
            event: 'login_appearance.updated',
            auditable: $setting,
            oldValues: $oldValues,
            newValues: $newValues,
            schoolId: 0
        );
    }

    /**
     * Log permission changes on a role.
     *
     * @param  array<string>  $oldPermissions
     * @param  array<string>  $newPermissions
     */
    public function logPermissionChange(Role $role, array $oldPermissions, array $newPermissions): void
    {
        $added = array_values(array_diff($newPermissions, $oldPermissions));
        $removed = array_values(array_diff($oldPermissions, $newPermissions));

        if (empty($added) && empty($removed)) {
            return;
        }

        $this->log(
            event: 'role.permissions_updated',
            auditable: $role,
            oldValues: ['permissions' => $oldPermissions, 'removed' => $removed],
            newValues: ['permissions' => $newPermissions, 'added' => $added],
            schoolId: $role->school_id
        );
    }

    /**
     * Log role assignment changes for a user.
     *
     * @param  array<string>  $oldRoles
     * @param  array<string>  $newRoles
     */
    public function logRoleAssignment(User $targetUser, array $oldRoles, array $newRoles): void
    {
        $this->log(
            event: 'user.roles_changed',
            auditable: $targetUser,
            oldValues: ['roles' => $oldRoles],
            newValues: ['roles' => $newRoles],
            schoolId: $targetUser->school_id
        );
    }

    /**
     * Log user status changes (active / suspended).
     */
    public function logUserStatusChange(User $targetUser, bool $oldStatus, bool $newStatus): void
    {
        $this->log(
            event: 'user.status_changed',
            auditable: $targetUser,
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $newStatus],
            schoolId: $targetUser->school_id
        );
    }

    /**
     * Log failed authorization or privilege escalation attempt.
     */
    public function logAuthorizationFailure(string $action, string $reason, ?Model $target = null): void
    {
        $this->log(
            event: "auth.failed.{$action}",
            auditable: $target,
            oldValues: null,
            newValues: ['reason' => $reason]
        );
    }
}
