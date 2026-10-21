<?php

namespace App\Domain\Attendance\DTOs;

class AttendanceEvaluationResult
{
    public function __construct(
        public string $type, // check_in, check_out, duplicate, rejected
        public string $dayStatus, // present, late, excused, sick, absent, or rejected
        public int $lateMinutes = 0,
        public int $earlyDepartureMinutes = 0,
        public bool $isAccepted = true,
        public ?string $rejectReason = null,
    ) {}

    public static function checkIn(string $status, int $lateMinutes = 0): self
    {
        return new self(
            type: 'check_in',
            dayStatus: $status,
            lateMinutes: $lateMinutes,
            earlyDepartureMinutes: 0,
            isAccepted: true,
        );
    }

    public static function checkOut(string $existingStatus, int $earlyDepartureMinutes = 0): self
    {
        return new self(
            type: 'check_out',
            dayStatus: $existingStatus,
            lateMinutes: 0,
            earlyDepartureMinutes: $earlyDepartureMinutes,
            isAccepted: true,
        );
    }

    public static function duplicate(string $reason): self
    {
        return new self(
            type: 'duplicate',
            dayStatus: 'present',
            isAccepted: false,
            rejectReason: $reason,
        );
    }

    public static function rejected(string $reason): self
    {
        return new self(
            type: 'rejected',
            dayStatus: 'rejected',
            isAccepted: false,
            rejectReason: $reason,
        );
    }
}
