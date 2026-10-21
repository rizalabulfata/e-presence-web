<?php

namespace App\Policies;

use App\Domain\Academic\Models\AcademicYear;
use App\Models\User;

class AcademicYearPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, AcademicYear $academicYear): bool
    {
        if ($user->school_id && $academicYear->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, AcademicYear $academicYear): bool
    {
        if ($user->school_id && $academicYear->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, AcademicYear $academicYear): bool
    {
        if ($user->school_id && $academicYear->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
