<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Roster\Models\Person;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ScheduleResolver
{
    /**
     * Resolve the active schedule for a person on a specific date.
     * Returns null if the day is a school holiday / non-school day.
     */
    public function resolve(Person $person, CarbonInterface|string $date): ?Schedule
    {
        $dateObj = is_string($date) ? CarbonImmutable::parse($date) : CarbonImmutable::instance($date);
        $dateString = $dateObj->toDateString();
        $dayOfWeek = $dateObj->dayOfWeekIso; // 1 (Monday) .. 7 (Sunday)

        // 1. Check School Calendar overrides
        $calendarDay = CalendarDay::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->where('date', $dateString)
            ->first();
        if ($calendarDay) {
            if (! $calendarDay->is_school_day) {
                return null; // Holiday or off-day
            }

            if ($calendarDay->custom_schedule_id && $calendarDay->customSchedule) {
                return $calendarDay->customSchedule;
            }
        }

        // 2. Class-specific schedule
        if ($person->class_group_id) {
            $classSchedule = Schedule::withoutSchoolScope()
                ->where('school_id', $person->school_id)
                ->active()
                ->where('class_group_id', $person->class_group_id)
                ->forDay($dayOfWeek)
                ->first();

            if ($classSchedule) {
                return $classSchedule;
            }
        }

        // 3. Grade-specific schedule
        $gradeId = $person->classGroup?->grade_id;
        if ($gradeId) {
            $gradeSchedule = Schedule::withoutSchoolScope()
                ->where('school_id', $person->school_id)
                ->active()
                ->where('grade_id', $gradeId)
                ->forDay($dayOfWeek)
                ->first();

            if ($gradeSchedule) {
                return $gradeSchedule;
            }
        }

        // 4. Default school-wide schedule for this day of week
        return Schedule::withoutSchoolScope()
            ->where('school_id', $person->school_id)
            ->active()
            ->whereNull('grade_id')
            ->whereNull('class_group_id')
            ->forDay($dayOfWeek)
            ->first();
    }
}
