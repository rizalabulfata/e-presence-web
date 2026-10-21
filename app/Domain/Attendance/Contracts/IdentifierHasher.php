<?php

namespace App\Domain\Attendance\Contracts;

interface IdentifierHasher
{
    public function hash(string $rawCredential, ?string $pepper = null): string;

    public function verify(string $rawCredential, string $knownHash, ?string $pepper = null): bool;
}
