<?php

namespace App\Domain\Shared\Contracts;

interface CurrentSchool
{
    public function get(): ?int;

    public function set(?int $schoolId): void;

    public function isSingleSchoolMode(): bool;
}
