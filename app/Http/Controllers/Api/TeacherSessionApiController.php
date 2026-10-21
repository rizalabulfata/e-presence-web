<?php

namespace App\Http\Controllers\Api;

use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Roster\Models\Person;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TeacherSessionApiController extends Controller
{
    /**
     * Get teaching sessions assigned to the authenticated teacher for today (or given date).
     */
    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();

        $teacherPerson = Person::withoutSchoolScope()
            ->where('user_id', $user->id)
            ->whereIn('type', ['teacher', 'staff'])
            ->first();

        if (! $teacherPerson) {
            return response()->json(['message' => 'Profil guru tidak ditemukan.'], 403);
        }

        $dateStr = $request->query('date', now()->toDateString());
        $dayOfWeek = Carbon::parse($dateStr)->dayOfWeekIso;

        $sessions = TimetableSession::withoutSchoolScope()
            ->where('school_id', $teacherPerson->school_id)
            ->where('teacher_id', $teacherPerson->id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->with(['classGroup', 'subject'])
            ->orderBy('start_time')
            ->get()
            ->map(fn (TimetableSession $s) => [
                'id' => $s->id,
                'class_group' => [
                    'id' => $s->classGroup?->id,
                    'name' => $s->classGroup?->name,
                ],
                'subject' => [
                    'id' => $s->subject?->id,
                    'code' => $s->subject?->code,
                    'name' => $s->subject?->name,
                ],
                'day_of_week' => $s->day_of_week,
                'start_time' => substr($s->start_time, 0, 5),
                'end_time' => substr($s->end_time, 0, 5),
                'room' => $s->room,
            ]);

        return response()->json([
            'teacher' => [
                'id' => $teacherPerson->id,
                'name' => $teacherPerson->name,
            ],
            'date' => $dateStr,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Get roster of students for a session with current/derived attendance status.
     */
    public function roster(Request $request, int $id, SessionAttendanceService $service): JsonResponse
    {
        $session = TimetableSession::withoutSchoolScope()
            ->with(['classGroup', 'subject', 'teacher'])
            ->find($id);

        if (! $session) {
            return response()->json(['message' => 'Sesi jadwal tidak ditemukan.'], 404);
        }

        $dateStr = $request->query('date', now()->toDateString());
        $roster = $service->getSessionRoster($session, $dateStr);

        return response()->json([
            'session' => [
                'id' => $session->id,
                'class_name' => $session->classGroup?->name,
                'subject_name' => $session->subject?->name,
                'start_time' => substr($session->start_time, 0, 5),
                'end_time' => substr($session->end_time, 0, 5),
                'room' => $session->room,
            ],
            'date' => $dateStr,
            'roster' => $roster,
        ]);
    }

    /**
     * Record roll-call attendance for a session on a date.
     */
    public function recordRollCall(Request $request, int $id, SessionAttendanceService $service): JsonResponse
    {
        $session = TimetableSession::withoutSchoolScope()->find($id);

        if (! $session) {
            return response()->json(['message' => 'Sesi jadwal tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.person_id' => ['required', 'integer'],
            'records.*.status' => ['required', 'string', 'in:present,late,sick,excused,absent'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = $service->recordTeacherRollCall(
            $session,
            $validated['date'],
            $validated['records'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'updated_count' => $saved->count(),
        ]);
    }
}
