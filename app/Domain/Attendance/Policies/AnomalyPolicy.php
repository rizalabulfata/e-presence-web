<?php

declare(strict_types=1);

namespace App\Domain\Attendance\Policies;

use App\Domain\Attendance\Models\Anomaly;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AnomalyPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('ViewAny:Anomaly');
    }

    public function view(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('View:Anomaly');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Create:Anomaly');
    }

    public function update(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Update:Anomaly');
    }

    public function delete(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Delete:Anomaly');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Anomaly');
    }

    public function restore(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->can('Restore:Anomaly');
    }

    public function forceDelete(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->can('ForceDelete:Anomaly');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Anomaly');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Anomaly');
    }

    public function replicate(AuthUser $authUser, Anomaly $anomaly): bool
    {
        return $authUser->can('Replicate:Anomaly');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Anomaly');
    }
}
