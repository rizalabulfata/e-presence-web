<?php

declare(strict_types=1);

namespace App\Domain\Card\Services;

use App\Domain\Attendance\Services\RfidNormalizer;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;

class HashRfidUidService
{
    public function __construct(
        protected RfidNormalizer $normalizer
    ) {}

    /**
     * Normalize raw UID and compute its cryptographic HMAC-SHA256 hash.
     *
     * @return array{hash: string, normalized: string, preview: string}
     */
    public function hash(
        string $rawUid,
        ?string $readerProfile = null,
        ?string $pepper = null,
        School|int|null $school = null
    ): array {
        if ($school === null && app()->bound(CurrentSchool::class)) {
            $schoolId = app(CurrentSchool::class)->get();
            if ($schoolId !== null) {
                $school = School::find($schoolId);
            }
        } elseif (is_int($school)) {
            $school = School::find($school);
        }

        if ($school instanceof School) {
            $readerProfile ??= $school->getReaderProfile();
            $pepper ??= $school->rfid_pepper;
        }

        $normalized = $this->normalizeUid($rawUid, $readerProfile);

        $secret = $pepper ?? config('app.rfid_pepper', env('RFID_PEPPER', 'schoolabsen-default-rfid-pepper'));
        $hash = hash_hmac('sha256', $normalized, $secret);

        $preview = strlen($normalized) >= 4
            ? '****'.substr($normalized, -4)
            : '****';

        return [
            'hash' => $hash,
            'normalized' => $normalized,
            'preview' => $preview,
        ];
    }

    /**
     * Normalize raw UID according to reader profile rules without hashing.
     */
    public function normalizeUid(string $rawUid, ?string $readerProfile = null): string
    {
        $normalized = $this->normalizer->normalize($rawUid);

        if ($readerProfile === 'reverse_hex' && strlen($normalized) % 2 === 0) {
            $bytes = str_split($normalized, 2);
            $normalized = implode('', array_reverse($bytes));
        } elseif ($readerProfile === 'decimal_10' && ctype_digit($normalized)) {
            $intVal = (int) $normalized;
            $normalized = strtoupper(dechex($intVal));
        }

        return $normalized;
    }
}
