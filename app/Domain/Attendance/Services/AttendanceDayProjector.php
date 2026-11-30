<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\DTOs\AttendanceEvaluationResult;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Roster\Models\Person;

class AttendanceDayProjector
{
    /**
     * Project an attendance event into the daily attendance ledger.
     */
    public function projectEvent(
        AttendanceEvent $event,
        Person $person,
        AttendanceEvaluationResult $evaluation
    ): AttendanceDay {
        $tz = $event->school?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $date = $event->scanned_at->setTimezone($tz)->toDateString();

        /** @var AttendanceDay|null $day */
        $day = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $event->school_id)
            ->where('person_id', $person->id)
            ->whereDate('date', $date)
            ->first();

        if (! $day) {
            $day = new AttendanceDay([
                'school_id' => $event->school_id,
                'person_id' => $person->id,
                'date' => $date,
            ]);
        }

        // If day was manually adjusted by an administrator, do not overwrite the status
        if ($day->exists && $day->is_manual_override) {
            if ($evaluation->type === 'check_out') {
                $day->out_time = $event->scanned_at;
                $day->last_out_event_id = $event->id;
                $day->save();
            }

            return $day;
        }

        if ($evaluation->type === 'check_in') {
            $day->status = $evaluation->dayStatus;
            $day->in_time = $event->scanned_at;
            $day->first_in_event_id = $event->id;
            $day->late_minutes = $evaluation->lateMinutes;
        } elseif ($evaluation->type === 'check_out') {
            $day->out_time = $event->scanned_at;
            $day->last_out_event_id = $event->id;
            $day->early_departure_minutes = $evaluation->earlyDepartureMinutes;

            if (! empty($event->raw_payload['operator_notes'])) {
                $day->notes = $event->raw_payload['operator_notes'];
            }
        }

        $day->save();

        return $day;
    }
}
