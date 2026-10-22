<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Roster\Models\Identifier;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class IdentifierPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.lookup_owner');
    }

    public function view(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.lookup_owner');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.assign');
    }

    public function update(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.replace');
    }

    public function delete(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.retire');
    }

    public function assign(User $user, ?Identifier $identifier = null): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.assign');
    }

    public function replace(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.replace');
    }

    public function suspend(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.block');
    }

    public function block(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.block');
    }

    public function reinstate(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.reinstate');
    }

    public function retire(User $user, Identifier $identifier): bool
    {
        if ($user->school_id && $identifier->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.retire');
    }

    public function rapidEnrol(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.rapid_enrol');
    }

    public function import(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.import');
    }

    public function lookupOwner(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.lookup_owner');
    }
}
