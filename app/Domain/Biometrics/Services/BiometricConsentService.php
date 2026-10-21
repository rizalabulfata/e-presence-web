<?php

namespace App\Domain\Biometrics\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;

class BiometricConsentService
{
    /**
     * Check if a person has valid, active consent for the given scope (P3-DOM-01).
     */
    public function hasValidConsent(Person $person, string $scope = 'all'): bool
    {
        $allowedScopes = ($scope === 'all')
            ? ['all', 'fingerprint', 'face']
            : ['all', $scope];

        return BiometricConsent::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('person_id', $person->id)
            ->where('status', 'granted')
            ->whereNull('revoked_at')
            ->whereIn('scope', $allowedScopes)
            ->exists();
    }

    /**
     * Grant or update biometric consent for a person.
     *
     * @param  array{ip?: string|null, user_agent?: string|null, user_id?: int|null}  $auditMeta
     */
    public function grantConsent(
        Person $person,
        ?Guardian $guardian = null,
        string $scope = 'all',
        ?string $evidencePath = null,
        array $auditMeta = []
    ): BiometricConsent {
        $consent = BiometricConsent::withoutSchoolScope()->updateOrCreate(
            [
                'school_id' => $person->school_id,
                'person_id' => $person->id,
            ],
            [
                'guardian_id' => $guardian?->id,
                'scope' => $scope,
                'status' => 'granted',
                'granted_at' => now(),
                'revoked_at' => null,
                'revoked_reason' => null,
                'evidence_path' => $evidencePath,
                'ip_address' => $auditMeta['ip'] ?? request()->ip(),
                'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
            ]
        );

        AuditLog::create([
            'school_id' => $person->school_id,
            'user_id' => $auditMeta['user_id'] ?? auth()->id(),
            'event' => 'biometric_consent.granted',
            'auditable_type' => BiometricConsent::class,
            'auditable_id' => $consent->id,
            'new_values' => [
                'person_id' => $person->id,
                'guardian_id' => $guardian?->id,
                'scope' => $scope,
                'granted_at' => $consent->granted_at?->toIso8601String(),
            ],
            'ip_address' => $auditMeta['ip'] ?? request()->ip(),
            'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
            'created_at' => now(),
        ]);

        return $consent;
    }

    /**
     * Revoke consent and execute deletion pipeline for biometrics (P3-DOM-02).
     *
     * @param  array{ip?: string|null, user_agent?: string|null, user_id?: int|null}  $auditMeta
     */
    public function revokeConsent(
        Person $person,
        ?Guardian $guardian = null,
        ?string $reason = null,
        array $auditMeta = []
    ): BiometricConsent {
        $consent = BiometricConsent::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('person_id', $person->id)
            ->first();

        if ($consent) {
            $consent->update([
                'status' => 'revoked',
                'revoked_at' => now(),
                'revoked_reason' => $reason,
                'ip_address' => $auditMeta['ip'] ?? request()->ip(),
                'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
            ]);
        } else {
            $consent = BiometricConsent::withoutSchoolScope()->create([
                'school_id' => $person->school_id,
                'person_id' => $person->id,
                'guardian_id' => $guardian?->id,
                'scope' => 'all',
                'status' => 'revoked',
                'granted_at' => null,
                'revoked_at' => now(),
                'revoked_reason' => $reason,
                'ip_address' => $auditMeta['ip'] ?? request()->ip(),
                'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
            ]);
        }

        // P3-DOM-02: Deletion pipeline - revoke and purge biometric identifiers
        $this->purgeBiometricData($person, $consent->scope ?? 'all', $auditMeta);

        AuditLog::create([
            'school_id' => $person->school_id,
            'user_id' => $auditMeta['user_id'] ?? auth()->id(),
            'event' => 'biometric_consent.revoked',
            'auditable_type' => BiometricConsent::class,
            'auditable_id' => $consent->id,
            'new_values' => [
                'person_id' => $person->id,
                'reason' => $reason,
                'revoked_at' => $consent->revoked_at?->toIso8601String(),
            ],
            'ip_address' => $auditMeta['ip'] ?? request()->ip(),
            'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
            'created_at' => now(),
        ]);

        return $consent;
    }

    /**
     * Purge all biometric identifiers for the person matching the revoked scope (P3-DOM-02).
     *
     * @param  array{ip?: string|null, user_agent?: string|null, user_id?: int|null}  $auditMeta
     */
    public function purgeBiometricData(Person $person, string $scope = 'all', array $auditMeta = []): int
    {
        $targetTypes = match ($scope) {
            'fingerprint' => ['fingerprint'],
            'face' => ['face'],
            default => ['fingerprint', 'face'],
        };

        $identifiers = Identifier::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('person_id', $person->id)
            ->whereIn('type', $targetTypes)
            ->where('status', 'active')
            ->get();

        $count = $identifiers->count();

        foreach ($identifiers as $identifier) {
            $identifier->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);
        }

        if ($count > 0) {
            AuditLog::create([
                'school_id' => $person->school_id,
                'user_id' => $auditMeta['user_id'] ?? auth()->id(),
                'event' => 'biometric_identifiers.purged',
                'auditable_type' => Person::class,
                'auditable_id' => $person->id,
                'new_values' => [
                    'purged_count' => $count,
                    'types' => $targetTypes,
                    'action' => 'revoked_due_to_consent_withdrawal',
                ],
                'ip_address' => $auditMeta['ip'] ?? request()->ip(),
                'user_agent' => $auditMeta['user_agent'] ?? request()->userAgent(),
                'created_at' => now(),
            ]);
        }

        return $count;
    }
}
