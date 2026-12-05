<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\DTOs\AttendanceEvaluationResult;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Roster\Models\Person;
use Carbon\CarbonImmutable;

class AttendanceRuleEngine
{
    /**
     * Pure PHP attendance rule evaluation engine.
     */
    public function evaluate(
        Person $person,
        CarbonImmutable $scannedAt,
        ?Schedule $schedule,
        ?AttendanceDay $currentDay = null,
        int $debounceSeconds = 60
    ): AttendanceEvaluationResult {
        // 1. Outside schedule / holiday
        if (! $schedule) {
            return AttendanceEvaluationResult::rejected('outside_schedule');
        }

        $dateStr = $scannedAt->toDateString();
        $tz = $scannedAt->getTimezone();

        // 2. Debounce Check: Prevent accidental double-tapping within debounce threshold
        if ($currentDay) {
            $lastEventTime = $currentDay->out_time ?? $currentDay->in_time;
            if ($lastEventTime) {
                $lastTimeString = $lastEventTime instanceof \DateTimeInterface
                    ? $lastEventTime->format('Y-m-d H:i:s')
                    : (string) $lastEventTime;

                $lastCarbon = CarbonImmutable::parse($lastTimeString, $tz);

                if (abs($scannedAt->diffInSeconds($lastCarbon)) < $debounceSeconds) {
                    return AttendanceEvaluationResult::duplicate('Tap ignored: debounced within threshold.');
                }
            }
        }

        // 3. Determine if this is Check-In or Check-Out
        $hasCheckedIn = $currentDay && $currentDay->in_time !== null;

        if (! $hasCheckedIn) {
            // Mode: CHECK-IN
            $cutoff = CarbonImmutable::parse("{$dateStr} {$schedule->checkin_cutoff}", $tz);

            if ($scannedAt->greaterThan($cutoff)) {
                $lateMinutes = (int) ceil($cutoff->diffInRealMinutes($scannedAt));

                return AttendanceEvaluationResult::checkIn('late', $lateMinutes);
            }

            return AttendanceEvaluationResult::checkIn('present', 0);
        }

        // Mode: CHECK-OUT — prevent overwriting if check-out is already recorded today
        if ($currentDay->out_time !== null) {
            return AttendanceEvaluationResult::duplicate('Check-out already recorded for today.');
        }

        $checkoutStart = CarbonImmutable::parse("{$dateStr} {$schedule->checkout_start}", $tz);
        $earlyMinutes = 0;

        if ($scannedAt->lessThan($checkoutStart)) {
            $earlyMinutes = (int) ceil($scannedAt->diffInRealMinutes($checkoutStart));
        }

        return AttendanceEvaluationResult::checkOut($currentDay->status ?? 'present', $earlyMinutes);
    }
}
