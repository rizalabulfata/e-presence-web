<?php

declare(strict_types=1);

namespace App\Domain\Academic\Policies;

use App\Domain\Academic\Models\TimetableSession;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TimetableSessionPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->isTeacher() || $authUser->can('ViewAny:TimetableSession');
    }

    public function view(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->isTeacher() || $authUser->can('View:TimetableSession');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Create:TimetableSession');
    }

    public function update(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Update:TimetableSession');
    }

    public function delete(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Delete:TimetableSession');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TimetableSession');
    }

    public function restore(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->can('Restore:TimetableSession');
    }

    public function forceDelete(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->can('ForceDelete:TimetableSession');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TimetableSession');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TimetableSession');
    }

    public function replicate(AuthUser $authUser, TimetableSession $timetableSession): bool
    {
        return $authUser->can('Replicate:TimetableSession');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TimetableSession');
    }
}
