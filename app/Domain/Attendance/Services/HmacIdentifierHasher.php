<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Contracts\IdentifierHasher;

class HmacIdentifierHasher implements IdentifierHasher
{
    public function hash(string $rawCredential, ?string $pepper = null): string
    {
        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($rawCredential)) ?? '');
        $secret = $pepper ?? config('app.rfid_pepper', env('RFID_PEPPER', 'schoolabsen-default-rfid-pepper'));

        return hash_hmac('sha256', $normalized, $secret);
    }

    public function verify(string $rawCredential, string $knownHash, ?string $pepper = null): bool
    {
        return hash_equals($this->hash($rawCredential, $pepper), $knownHash);
    }
}
