<?php

namespace App\Policies;

use App\Domain\Attendance\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSchoolAdmin() || $user->isTeacher();
    }

    public function view(User $user, Schedule $schedule): bool
    {
        return ! $user->school_id || $schedule->school_id === $user->school_id;
    }

    public function create(User $user): bool
    {
        return $user->isSchoolAdmin();
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $user->isSchoolAdmin() && (! $user->school_id || $schedule->school_id === $user->school_id);
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->isSchoolAdmin() && (! $user->school_id || $schedule->school_id === $user->school_id);
    }
}
