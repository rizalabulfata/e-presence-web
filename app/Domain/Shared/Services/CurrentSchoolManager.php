<?php

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;

class CurrentSchoolManager implements CurrentSchool
{
    protected ?int $currentSchoolId = 1;

    protected ?School $cachedSchool = null;

    public function get(): ?int
    {
        return $this->currentSchoolId;
    }

    public function set(?int $schoolId): void
    {
        $this->currentSchoolId = $schoolId;
        $this->cachedSchool = null;

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId($schoolId);
        }
    }

    public function school(): ?School
    {
        if ($this->currentSchoolId === null) {
            return null;
        }

        if ($this->cachedSchool === null || $this->cachedSchool->id !== $this->currentSchoolId) {
            $this->cachedSchool = School::find($this->currentSchoolId);
        }

        return $this->cachedSchool;
    }

    public function isSingleSchoolMode(): bool
    {
        return true;
    }
}
