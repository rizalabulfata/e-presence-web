<?php

namespace App\Policies;

use App\Domain\Roster\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, Guardian $guardian): bool
    {
        if ($user->school_id && $guardian->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Guardian $guardian): bool
    {
        if ($user->school_id && $guardian->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        if ($user->school_id && $guardian->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
