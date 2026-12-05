<?php

declare(strict_types=1);

namespace App\Domain\Card\Policies;

use App\Domain\Card\Models\CardBatch;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CardBatchPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CardBatch');
    }

    public function view(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('View:CardBatch');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CardBatch');
    }

    public function update(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('Update:CardBatch');
    }

    public function delete(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('Delete:CardBatch');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CardBatch');
    }

    public function restore(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('Restore:CardBatch');
    }

    public function forceDelete(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('ForceDelete:CardBatch');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CardBatch');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CardBatch');
    }

    public function replicate(AuthUser $authUser, CardBatch $cardBatch): bool
    {
        return $authUser->can('Replicate:CardBatch');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CardBatch');
    }
}
