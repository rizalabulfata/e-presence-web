<?php

namespace App\Policies;

use App\Domain\Academic\Models\Grade;
use App\Models\User;

class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, Grade $grade): bool
    {
        if ($user->school_id && $grade->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Grade $grade): bool
    {
        if ($user->school_id && $grade->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, Grade $grade): bool
    {
        if ($user->school_id && $grade->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
