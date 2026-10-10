<?php

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Contracts\CurrentSchool;

class CurrentSchoolManager implements CurrentSchool
{
    protected ?int $currentSchoolId = 1;

    public function get(): ?int
    {
        return $this->currentSchoolId;
    }

    public function set(?int $schoolId): void
    {
        $this->currentSchoolId = $schoolId;
    }

    public function isSingleSchoolMode(): bool
    {
        return true;
    }
}
