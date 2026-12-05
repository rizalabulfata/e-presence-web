<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SessionAttendanceService
{
    /**
     * Derive per-session attendance from daily gate attendance for all sessions on a given date.
     *
     * @return Collection<int, SessionAttendance>
     */
    public function deriveForDate(School $school, CarbonInterface|string $date): Collection
    {
        $timezone = $school->timezone ?? 'Asia/Jakarta';
        $carbonDate = is_string($date) ? Carbon::parse($date, $timezone) : $date->copy()->setTimezone($timezone);
        $dateStr = $carbonDate->toDateString();
        $dayOfWeek = $carbonDate->dayOfWeekIso; // 1 = Monday ... 7 = Sunday

        $sessions = TimetableSession::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->with(['classGroup.students' => fn ($q) => $q->where('status', 'active')])
            ->get();

        $derived = collect();

        foreach ($sessions as $session) {
            $students = $session->classGroup?->students ?? collect();
            if ($students->isEmpty()) {
                continue;
            }

            $personIds = $students->pluck('id')->all();

            $attendanceDays = AttendanceDay::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereIn('person_id', $personIds)
                ->whereDate('date', $dateStr)
                ->get()
                ->keyBy('person_id');

            $existingSessionAttendances = SessionAttendance::withoutSchoolScope()
                ->where('timetable_session_id', $session->id)
                ->whereDate('date', $dateStr)
                ->get()
                ->keyBy('person_id');

            $sessionStart = substr($session->start_time, 0, 8);
            if (strlen($sessionStart) === 5) {
                $sessionStart .= ':00';
            }

            foreach ($students as $student) {
                $existing = $existingSessionAttendances->get($student->id);

                // Preserve manual roll call by teacher
                if ($existing && $existing->source === 'teacher_mark') {
                    $derived->push($existing);

                    continue;
                }

                $dayRecord = $attendanceDays->get($student->id);
                $status = 'absent';

                if ($dayRecord) {
                    if (in_array($dayRecord->status, ['sick', 'excused', 'absent'], true)) {
                        $status = $dayRecord->status;
                    } elseif (in_array($dayRecord->status, ['present', 'late'], true)) {
                        // Compare arrival time with session start
                        if ($dayRecord->in_time && $dayRecord->in_time->format('H:i:s') > $sessionStart) {
                            $status = 'late';
                        } else {
                            $status = 'present';
                        }

                        // Check if student departed before session start
                        if ($dayRecord->out_time && $dayRecord->out_time->format('H:i:s') <= $sessionStart) {
                            $status = 'absent';
                        }
                    }
                }

                $record = SessionAttendance::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'timetable_session_id' => $session->id,
                        'person_id' => $student->id,
                        'date' => $dateStr,
                    ],
                    [
                        'status' => $status,
                        'source' => 'derived_gate',
                    ]
                );

                $derived->push($record);
            }
        }

        return $derived;
    }

    /**
     * Record teacher manual roll-call or scan for a session on a date.
     *
     * @param  array<int, array{person_id: int, status: string, remarks?: string|null}>  $records
     * @return Collection<int, SessionAttendance>
     */
    public function recordTeacherRollCall(
        TimetableSession $session,
        CarbonInterface|string $date,
        array $records,
        ?User $teacherUser = null,
        ?int $substituteTeacherId = null,
        string $source = 'teacher_mark'
    ): Collection {
        $school = $session->school ?? School::find($session->school_id);
        $timezone = $school->timezone ?? 'Asia/Jakarta';
        $carbonDate = is_string($date) ? Carbon::parse($date, $timezone) : $date;
        $dateStr = $carbonDate->toDateString();

        $saved = collect();

        foreach ($records as $record) {
            $sessionAttendance = SessionAttendance::withoutSchoolScope()->updateOrCreate(
                [
                    'school_id' => $session->school_id,
                    'timetable_session_id' => $session->id,
                    'person_id' => $record['person_id'],
                    'date' => $dateStr,
                ],
                [
                    'status' => $record['status'],
                    'source' => $source,
                    'remarks' => $record['remarks'] ?? null,
                    'marked_by_user_id' => $teacherUser?->id,
                    'substitute_teacher_id' => $substituteTeacherId,
                ]
            );

            $saved->push($sessionAttendance);
        }

        return $saved;
    }

    /**
     * Get roster of students for a session on a date with their current or derived status.
     *
     * @return Collection<int, array{person_id: int, name: string, identifier_number: string|null, status: string, source: string, remarks: string|null}>
     */
    public function getSessionRoster(TimetableSession $session, CarbonInterface|string $date): Collection
    {
        $school = $session->school ?? School::find($session->school_id);
        $timezone = $school->timezone ?? 'Asia/Jakarta';
        $carbonDate = is_string($date) ? Carbon::parse($date, $timezone) : $date;
        $dateStr = $carbonDate->toDateString();

        $students = $session->classGroup?->students()
            ->where('status', 'active')
            ->orderBy('name')
            ->get() ?? collect();

        $existing = SessionAttendance::withoutSchoolScope()
            ->where('timetable_session_id', $session->id)
            ->whereDate('date', $dateStr)
            ->get()
            ->keyBy('person_id');

        $gateRecords = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $session->school_id)
            ->whereIn('person_id', $students->pluck('id'))
            ->whereDate('date', $dateStr)
            ->get()
            ->keyBy('person_id');

        $sessionStart = substr($session->start_time, 0, 8);
        if (strlen($sessionStart) === 5) {
            $sessionStart .= ':00';
        }

        return $students->map(function ($student) use ($existing, $gateRecords, $sessionStart) {
            if ($record = $existing->get($student->id)) {
                return [
                    'person_id' => $student->id,
                    'name' => $student->name,
                    'identifier_number' => $student->identifier_number,
                    'status' => $record->status,
                    'source' => $record->source,
                    'remarks' => $record->remarks,
                ];
            }

            // Derive on the fly if not yet persisted
            $gate = $gateRecords->get($student->id);
            $status = 'absent';

            if ($gate) {
                if (in_array($gate->status, ['sick', 'excused', 'absent'], true)) {
                    $status = $gate->status;
                } elseif (in_array($gate->status, ['present', 'late'], true)) {
                    if ($gate->in_time && $gate->in_time->format('H:i:s') > $sessionStart) {
                        $status = 'late';
                    } else {
                        $status = 'present';
                    }

                    if ($gate->out_time && $gate->out_time->format('H:i:s') <= $sessionStart) {
                        $status = 'absent';
                    }
                }
            }

            return [
                'person_id' => $student->id,
                'name' => $student->name,
                'identifier_number' => $student->identifier_number,
                'status' => $status,
                'source' => 'derived_gate',
                'remarks' => null,
            ];
        });
    }
}
