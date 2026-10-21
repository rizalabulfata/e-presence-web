<?php

namespace App\Domain\Biometrics\Services;

use App\Domain\Biometrics\Exceptions\BiometricConsentMissingException;
use App\Domain\Biometrics\Exceptions\LowQualityBiometricException;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;

class FingerprintEnrolmentService
{
    public function __construct(
        protected BiometricConsentService $consentService
    ) {}

    /**
     * Enroll a fingerprint template for a person (P3-DOM-01 & P3-DB-02).
     *
     * @throws BiometricConsentMissingException
     * @throws LowQualityBiometricException
     */
    public function enroll(
        Person $person,
        string $templateData,
        int $qualityScore = 80,
        int $fingerIndex = 1
    ): Identifier {
        // P3-DOM-01: Enrolment gate
        if (! $this->consentService->hasValidConsent($person, 'fingerprint')) {
            throw new BiometricConsentMissingException(
                'Pendaftaran biometrik ditolak: siswa belum memiliki persetujuan wali murid yang aktif (§11.4).'
            );
        }

        // Quality check
        if ($qualityScore < 50) {
            throw new LowQualityBiometricException(
                "Kualitas sidik jari terlalu rendah ({$qualityScore}%). Minimal 50% untuk pendaftaran yang andal."
            );
        }

        $school = $person->school;
        $pepper = $school->rfid_pepper ?? config('app.rfid_pepper', 'schoolabsen-default-rfid-pepper');

        // Deterministic hash of template for lookup matching
        $credentialHash = hash('sha256', $pepper.':FP:'.$templateData);

        // Revoke any existing active fingerprint identifier for this finger index if updating
        Identifier::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('person_id', $person->id)
            ->where('type', 'fingerprint')
            ->where('status', 'active')
            ->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);

        $identifier = Identifier::withoutSchoolScope()->create([
            'school_id' => $person->school_id,
            'person_id' => $person->id,
            'type' => 'fingerprint',
            'credential_hash' => $credentialHash,
            'raw_preview' => 'FP-'.strtoupper(substr($credentialHash, 0, 6)),
            'template_data' => $templateData,
            'quality_score' => $qualityScore,
            'status' => 'active',
            'assigned_at' => now(),
        ]);

        // Publish sync change for offline scanners
        SyncChange::create([
            'school_id' => $person->school_id,
            'entity_type' => 'identifier',
            'entity_id' => (string) $identifier->id,
            'operation' => 'created',
            'payload' => [
                'id' => $identifier->id,
                'person_id' => $identifier->person_id,
                'type' => $identifier->type,
                'credential_hash' => $identifier->credential_hash,
                'template_data' => $identifier->template_data,
                'quality_score' => $identifier->quality_score,
                'status' => $identifier->status,
            ],
            'created_at' => now(),
        ]);

        return $identifier;
    }
}
