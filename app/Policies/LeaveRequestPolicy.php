<?php

namespace App\Policies;

use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Roster\Models\Person;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin() || $user->isTeacher() || $user->isGuardian() ||
            $user->hasRole(['super_admin', 'school_admin', 'staff', 'attendance_admin', 'homeroom_teacher', 'guardian']);
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->hasRole(['super_admin', 'school_admin', 'staff', 'attendance_admin'])) {
            return true;
        }

        $person = $user->person ?? Person::where('user_id', $user->id)->first();

        if (($user->isTeacher() || $user->hasRole('homeroom_teacher')) && $person) {
            $student = $leaveRequest->person;

            return $student && $student->classGroup && $student->classGroup->homeroom_teacher_id === $person->id;
        }

        if (($user->isGuardian() || $user->hasRole('guardian')) && $user->guardian) {
            return $leaveRequest->guardian_id === $user->guardian->id ||
                $user->guardian->persons()->where('persons.id', $leaveRequest->person_id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isGuardian() || $user->hasRole(['super_admin', 'school_admin', 'guardian']);
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->hasRole(['super_admin', 'school_admin', 'staff', 'attendance_admin'])) {
            return true;
        }

        $person = $user->person ?? Person::where('user_id', $user->id)->first();

        // Homeroom teachers can approve/reject leave requests for their own class
        if (($user->isTeacher() || $user->hasRole('homeroom_teacher')) && $person) {
            $student = $leaveRequest->person;

            return $student && $student->classGroup && $student->classGroup->homeroom_teacher_id === $person->id;
        }

        return false;
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->school_id && $leaveRequest->school_id !== $user->school_id) {
            return false;
        }

        return $user->isSchoolAdmin();
    }
}
