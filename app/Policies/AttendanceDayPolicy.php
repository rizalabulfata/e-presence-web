<?php

namespace App\Policies;

use App\Domain\Attendance\Models\AttendanceDay;
use App\Models\User;

class AttendanceDayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher() || $user->isGuardian();
    }

    public function view(User $user, AttendanceDay $attendanceDay): bool
    {
        if ($user->school_id && $attendanceDay->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $user->person) {
            $person = $attendanceDay->person;

            return $person && $person->classGroup && $person->classGroup->homeroom_teacher_id === $user->person->id;
        }

        if ($user->isGuardian() && $user->guardian) {
            return $user->guardian->persons()->where('persons.id', $attendanceDay->person_id)->exists();
        }

        return false;
    }

    public function update(User $user, AttendanceDay $attendanceDay): bool
    {
        if ($user->school_id && $attendanceDay->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }

    public function delete(User $user, AttendanceDay $attendanceDay): bool
    {
        return false; // Attendance days should not be hard deleted directly
    }
}
