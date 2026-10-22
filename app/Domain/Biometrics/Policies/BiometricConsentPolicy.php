<?php

declare(strict_types=1);

namespace App\Domain\Biometrics\Policies;

use App\Domain\Biometrics\Models\BiometricConsent;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class BiometricConsentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('ViewAny:BiometricConsent');
    }

    public function view(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('View:BiometricConsent');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Create:BiometricConsent');
    }

    public function update(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Update:BiometricConsent');
    }

    public function delete(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->isSuperAdmin() || $authUser->isSchoolAdmin() || $authUser->can('Delete:BiometricConsent');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BiometricConsent');
    }

    public function restore(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->can('Restore:BiometricConsent');
    }

    public function forceDelete(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->can('ForceDelete:BiometricConsent');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BiometricConsent');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BiometricConsent');
    }

    public function replicate(AuthUser $authUser, BiometricConsent $biometricConsent): bool
    {
        return $authUser->can('Replicate:BiometricConsent');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BiometricConsent');
    }
}
