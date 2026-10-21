<?php

namespace App\Domain\Shared\Contracts;

use App\Domain\Tenancy\Models\School;

interface CurrentSchool
{
    public function get(): ?int;

    public function set(?int $schoolId): void;

    public function school(): ?School;

    public function isSingleSchoolMode(): bool;
}
