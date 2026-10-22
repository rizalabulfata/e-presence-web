<?php

declare(strict_types=1);

namespace App\Domain\Card\Policies;

use App\Domain\Card\Models\CardReport;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CardReportPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CardReport');
    }

    public function view(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('View:CardReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CardReport');
    }

    public function update(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('Update:CardReport');
    }

    public function delete(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('Delete:CardReport');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CardReport');
    }

    public function restore(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('Restore:CardReport');
    }

    public function forceDelete(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('ForceDelete:CardReport');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CardReport');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CardReport');
    }

    public function replicate(AuthUser $authUser, CardReport $cardReport): bool
    {
        return $authUser->can('Replicate:CardReport');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CardReport');
    }
}
