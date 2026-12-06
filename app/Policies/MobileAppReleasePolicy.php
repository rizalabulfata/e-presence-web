<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Mobile\Models\MobileAppRelease;
use App\Models\User;

class MobileAppReleasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function view(User $user, MobileAppRelease $release): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function update(User $user, MobileAppRelease $release): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function delete(User $user, MobileAppRelease $release): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isSchoolAdmin();
    }
}
