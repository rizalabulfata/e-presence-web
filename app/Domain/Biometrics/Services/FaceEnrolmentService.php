<?php

namespace App\Domain\Biometrics\Services;

use App\Domain\Biometrics\Exceptions\BiometricConsentMissingException;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;

class FaceEnrolmentService
{
    public function __construct(
        protected BiometricConsentService $consentService
    ) {}

    /**
     * Enroll a facial recognition token/embedding for a person (P3-DB-03 & P3-DOM-04).
     *
     * @throws BiometricConsentMissingException
     */
    public function enroll(
        Person $person,
        string $facialToken,
        ?string $embeddingVector = null,
        int $qualityScore = 85
    ): Identifier {
        // P3-DOM-01: Enrolment consent gate
        if (! $this->consentService->hasValidConsent($person, 'face')) {
            throw new BiometricConsentMissingException(
                'Pendaftaran biometrik ditolak: siswa belum memiliki persetujuan wali murid untuk pengenalan wajah (§11.4).'
            );
        }

        $school = $person->school;
        $pepper = $school->rfid_pepper ?? config('app.rfid_pepper', 'schoolabsen-default-rfid-pepper');

        // Deterministic hash of facial token with school pepper
        $credentialHash = hash('sha256', $pepper.':FACE:'.$facialToken);

        // Revoke any existing active face identifier for this person
        Identifier::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('person_id', $person->id)
            ->where('type', 'face')
            ->where('status', 'active')
            ->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);

        $identifier = Identifier::withoutSchoolScope()->create([
            'school_id' => $person->school_id,
            'person_id' => $person->id,
            'type' => 'face',
            'credential_hash' => $credentialHash,
            'raw_preview' => 'FACE-'.strtoupper(substr($credentialHash, 0, 6)),
            'template_data' => $embeddingVector ?? $facialToken,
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
