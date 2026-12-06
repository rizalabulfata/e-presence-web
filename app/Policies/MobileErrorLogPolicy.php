<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Mobile\Models\MobileErrorLog;
use App\Models\User;

class MobileErrorLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function view(User $user, MobileErrorLog $log): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isSchoolAdmin() && $user->school_id !== null && $log->school_id === $user->school_id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MobileErrorLog $log): bool
    {
        return $this->view($user, $log);
    }

    public function delete(User $user, MobileErrorLog $log): bool
    {
        return $this->view($user, $log);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }
}
