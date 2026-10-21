<?php

namespace App\Domain\Attendance\Services;

class RfidNormalizer
{
    /**
     * Normalize raw RFID card UID input (e.g. from USB keyboard wedge or API).
     */
    public function normalize(string $rawUid): string
    {
        // 1. Trim surrounding whitespace
        $cleaned = trim($rawUid);

        // 2. Remove common hardware delimiter characters (: and - and spaces)
        $cleaned = str_replace([':', '-', ' ', '.'], '', $cleaned);

        // 3. Convert to uppercase
        $normalized = strtoupper($cleaned);

        // 4. Validate hexadecimal / alphanumeric representation
        if (! preg_match('/^[A-Z0-9]+$/', $normalized)) {
            // Strip any unexpected control characters
            $normalized = preg_replace('/[^A-Z0-9]/', '', $normalized) ?? '';
        }

        return $normalized;
    }

    /**
     * Check if normalized UID meets standard length requirements (at least 4 chars).
     */
    public function isValid(string $normalizedUid): bool
    {
        $len = strlen($normalizedUid);

        // Standard Mifare 4-byte (8 hex), Mifare 7-byte (14 hex), or 10-digit decimal RFID
        return $len >= 4 && $len <= 32;
    }
}
