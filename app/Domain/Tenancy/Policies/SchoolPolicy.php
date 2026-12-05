<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Policies;

use App\Domain\Tenancy\Models\School;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class SchoolPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->can('ViewAny:School');
    }

    public function view(AuthUser $authUser, School $school): bool
    {
        return $authUser->isSuperAdmin() || $authUser->can('View:School');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->can('Create:School');
    }

    public function update(AuthUser $authUser, School $school): bool
    {
        return $authUser->isSuperAdmin() || $authUser->can('Update:School');
    }

    public function delete(AuthUser $authUser, School $school): bool
    {
        return $authUser->isSuperAdmin() || $authUser->can('Delete:School');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:School');
    }

    public function restore(AuthUser $authUser, School $school): bool
    {
        return $authUser->can('Restore:School');
    }

    public function forceDelete(AuthUser $authUser, School $school): bool
    {
        return $authUser->can('ForceDelete:School');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:School');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:School');
    }

    public function replicate(AuthUser $authUser, School $school): bool
    {
        return $authUser->can('Replicate:School');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:School');
    }
}
