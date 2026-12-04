<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Academic\Models\Subject;
use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Attendance\Services\RfidNormalizer;
use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SubjectScanController extends Controller
{
    public function __construct(
        protected IdentifierHasher $hasher,
        protected RfidNormalizer $normalizer,
        protected SessionAttendanceService $attendanceService
    ) {}

    /**
     * Show the subject attendance scanner interface.
     */
    public function show(Request $request, string $code): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }

        $user = Auth::user();

        /** @var Subject $subject */
        $subject = Subject::where('unique_code', $code)
            ->where('is_active', true)
            ->firstOrFail();

        // Scope to user's school if applicable
        if ($user->school_id && $subject->school_id !== $user->school_id && ! $user->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki akses ke mata pelajaran sekolah ini.');
        }

        app(CurrentSchool::class)->set($subject->school_id);

        $currentUserPerson = $user->person;
        $isTeacherOrStaff = in_array($user->role, ['teacher', 'staff', 'homeroom_teacher'], true) || $currentUserPerson?->type === 'teacher';
        $isAdmin = $user->isSuperAdmin() || $user->isSchoolAdmin();

        if (! $isTeacherOrStaff && ! $isAdmin) {
            abort(403, 'Akses terbatas untuk guru dan staf pengajar.');
        }

        $school = $subject->school;
        $timezone = $school?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $dayOfWeek = $now->dayOfWeekIso; // 1 = Monday .. 7 = Sunday

        // All active timetable sessions for this subject
        $allSessions = TimetableSession::withoutSchoolScope()
            ->where('school_id', $subject->school_id)
            ->where('subject_id', $subject->id)
            ->where('is_active', true)
            ->with(['classGroup', 'teacher', 'academicYear'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $selectedSessionId = (int) $request->query('session_id', 0);

        /** @var TimetableSession|null $activeSession */
        $activeSession = null;
        if ($selectedSessionId > 0) {
            $activeSession = $allSessions->firstWhere('id', $selectedSessionId);
        }

        if (! $activeSession) {
            // Default to today's session, or first session
            $activeSession = $allSessions->firstWhere('day_of_week', $dayOfWeek) ?? $allSessions->first();
        }

        $isPrimaryTeacher = false;
        $isSubstituteTeacher = false;
        $isSessionOpen = (bool) $request->session()->get("session_opened_{$activeSession?->id}", false);
        $openedAsSubstitute = (bool) $request->session()->get("session_substitute_{$activeSession?->id}", false);

        if ($activeSession) {
            $assignedTeacherId = $activeSession->teacher_id;
            $currentPersonId = $currentUserPerson?->id;

            if ($assignedTeacherId && $currentPersonId && $assignedTeacherId === $currentPersonId) {
                $isPrimaryTeacher = true;
            } elseif ($isAdmin) {
                // Admins can supervise
                $isPrimaryTeacher = true;
            } else {
                $isSubstituteTeacher = true;
            }
        }

        // Student roster and current attendances for this session
        $roster = collect();
        $stats = [
            'total' => 0,
            'present' => 0,
            'late' => 0,
            'sick' => 0,
            'excused' => 0,
            'absent' => 0,
            'unmarked' => 0,
        ];

        if ($activeSession && $activeSession->classGroup) {
            $dateStr = $now->toDateString();
            $students = $activeSession->classGroup->students()
                ->where('status', 'active')
                ->orderBy('name')
                ->get();

            $existingAttendances = SessionAttendance::withoutSchoolScope()
                ->where('timetable_session_id', $activeSession->id)
                ->whereDate('date', $dateStr)
                ->with(['substituteTeacher'])
                ->get()
                ->keyBy('person_id');

            foreach ($students as $student) {
                $attendance = $existingAttendances->get($student->id);
                $status = $attendance?->status ?? 'unmarked';

                if ($attendance) {
                    $stats[$status] = ($stats[$status] ?? 0) + 1;
                } else {
                    $stats['unmarked']++;
                }

                $roster->push([
                    'person_id' => $student->id,
                    'name' => $student->name,
                    'identifier_number' => $student->identifier_number,
                    'status' => $status,
                    'time' => $attendance?->created_at ? $attendance->created_at->copy()->setTimezone($timezone)->format('H:i') : null,
                    'is_substitute' => (bool) $attendance?->substitute_teacher_id,
                    'substitute_teacher' => $attendance?->substituteTeacher?->name,
                    'remarks' => $attendance?->remarks,
                ]);
            }

            $stats['total'] = $students->count();
        }

        $theme = $school?->getClassroomScannerTheme() ?? 'playful';

        return view('scan.subject', [
            'theme' => $theme,
            'school' => $school,
            'timezone' => $timezone,
            'subject' => $subject,
            'activeSession' => $activeSession,
            'allSessions' => $allSessions,
            'isPrimaryTeacher' => $isPrimaryTeacher,
            'isSubstituteTeacher' => $isSubstituteTeacher,
            'isSessionOpen' => $isSessionOpen,
            'openedAsSubstitute' => $openedAsSubstitute,
            'currentUser' => $user,
            'currentPerson' => $currentUserPerson,
            'roster' => $roster,
            'stats' => $stats,
            'currentDate' => $now->translatedFormat('l, d F Y'),
        ]);
    }

    /**
     * Open or close attendance session for this subject.
     */
    public function toggleSession(Request $request, string $code): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }

        $request->validate([
            'session_id' => ['required', 'integer'],
            'action' => ['required', 'in:open,open_substitute,close'],
        ]);

        $subject = Subject::where('unique_code', $code)->firstOrFail();
        $session = TimetableSession::where('id', $request->input('session_id'))
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $action = $request->input('action');
        $user = Auth::user();
        $person = $user->person;
        $isAdmin = $user->isSuperAdmin() || $user->isSchoolAdmin();

        if ($action === 'open') {
            // Requirement 3: Can only be opened directly by assigned primary teacher or admin
            if ($session->teacher_id && $person?->id !== $session->teacher_id && ! $isAdmin) {
                return back()->with('error', __('scanner.subject.messages.only_primary_can_open'));
            }

            $request->session()->put("session_opened_{$session->id}", true);
            $request->session()->put("session_substitute_{$session->id}", false);

            return back()->with('success', __('scanner.subject.messages.opened_by_primary'));
        }

        if ($action === 'open_substitute') {
            // Requirement 4: Can be opened by another teacher as substitute teacher
            if ($session->teacher_id && $person?->id === $session->teacher_id) {
                // If the user IS the primary teacher, open as primary
                $request->session()->put("session_opened_{$session->id}", true);
                $request->session()->put("session_substitute_{$session->id}", false);

                return back()->with('success', __('scanner.subject.messages.opened_as_primary'));
            }

            $request->session()->put("session_opened_{$session->id}", true);
            $request->session()->put("session_substitute_{$session->id}", true);

            return back()->with('success', __('scanner.subject.messages.opened_as_substitute', ['name' => $person?->name ?? $user->name]));
        }

        if ($action === 'close') {
            $request->session()->forget("session_opened_{$session->id}");
            $request->session()->forget("session_substitute_{$session->id}");

            return back()->with('success', __('scanner.subject.messages.session_closed'));
        }

        return back();
    }

    /**
     * Process RFID tap or barcode scan for the subject session.
     */
    public function tap(Request $request, string $code): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => false, 'message' => __('scanner.subject.messages.session_expired')], 401);
        }

        $request->validate([
            'session_id' => ['required', 'integer'],
            'card_uid' => ['required', 'string'],
        ]);

        $subject = Subject::where('unique_code', $code)->firstOrFail();
        $session = TimetableSession::where('id', $request->input('session_id'))
            ->where('subject_id', $subject->id)
            ->with(['classGroup'])
            ->firstOrFail();

        $rawUid = trim($request->input('card_uid'));
        $schoolId = $subject->school_id;
        $timezone = $subject->school?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($timezone);
        $dateStr = $now->toDateString();

        // 1. Resolve normalized UID and credential hash
        $normalizedUid = $this->normalizer->normalize($rawUid);
        $credHash = $this->hasher->hash($normalizedUid);

        // 2. Lookup Identifier by credential hash
        $identifier = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $credHash)
            ->where('status', 'active')
            ->with('person')
            ->first();

        // Fallback: search person by identifier_number directly (NIS)
        $person = $identifier?->person;
        if (! $person) {
            $person = Person::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('identifier_number', $rawUid)
                ->where('status', 'active')
                ->first();
        }

        if (! $person) {
            return response()->json([
                'success' => false,
                'status' => 'unknown_card',
                'message' => __('scanner.subject.messages.uid_not_found', ['uid' => $rawUid]),
            ], 404);
        }

        // 3. Check student membership in this session's class group
        if ($person->class_group_id !== $session->class_group_id) {
            $studentClass = $person->classGroup?->name ?? __('scanner.subject.messages.other_class');

            return response()->json([
                'success' => false,
                'status' => 'wrong_class',
                'message' => __('scanner.subject.messages.student_wrong_class', [
                    'name' => $person->name,
                    'actual' => $studentClass,
                    'expected' => $session->classGroup?->name,
                ]),
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'class' => $studentClass,
                ],
            ], 422);
        }

        // 4. Calculate attendance status: present or late
        $startTime = substr($session->start_time, 0, 8);
        if (strlen($startTime) === 5) {
            $startTime .= ':00';
        }

        $status = 'present';
        if ($now->format('H:i:s') > $startTime) {
            $status = 'late';
        }

        $user = Auth::user();
        $currentUserPerson = $user->person;
        $isSubstitute = (bool) $request->session()->get("session_substitute_{$session->id}", false);
        $substituteTeacherId = null;
        $remarks = null;

        if ($isSubstitute && $currentUserPerson) {
            $substituteTeacherId = $currentUserPerson->id;
            $remarks = __('scanner.subject.messages.substitute_remark', ['name' => $currentUserPerson->name]);
        }

        // 5. Save or update Session Attendance
        $attendance = SessionAttendance::withoutSchoolScope()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'timetable_session_id' => $session->id,
                'person_id' => $person->id,
                'date' => $dateStr,
            ],
            [
                'status' => $status,
                'source' => 'subject_scan',
                'marked_by_user_id' => $user->id,
                'substitute_teacher_id' => $substituteTeacherId,
                'remarks' => $remarks,
            ]
        );

        $statusLabel = $status === 'late'
            ? __('scanner.subject.statuses.late')
            : __('scanner.subject.statuses.present');

        return response()->json([
            'success' => true,
            'status' => $status,
            'message' => __('scanner.subject.messages.attendance_recorded', [
                'name' => $person->name,
                'status' => $statusLabel,
            ]),
            'person' => [
                'id' => $person->id,
                'name' => $person->name,
                'identifier_number' => $person->identifier_number,
                'status' => $status,
                'time' => $now->format('H:i'),
                'is_substitute' => $isSubstitute,
                'substitute_teacher' => $currentUserPerson?->name,
            ],
        ]);
    }

    /**
     * Manually mark a student's status (Hadir, Sakit, Izin, Alpa) in the session.
     */
    public function markManual(Request $request, string $code): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => false, 'message' => __('scanner.subject.messages.session_expired')], 401);
        }

        $request->validate([
            'session_id' => ['required', 'integer'],
            'person_id' => ['required', 'integer'],
            'status' => ['required', 'in:present,late,sick,excused,absent'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $subject = Subject::where('unique_code', $code)->firstOrFail();
        $session = TimetableSession::where('id', $request->input('session_id'))
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $user = Auth::user();
        $currentUserPerson = $user->person;
        $isSubstitute = (bool) $request->session()->get("session_substitute_{$session->id}", false);
        $substituteTeacherId = $isSubstitute ? $currentUserPerson?->id : null;
        $customRemarks = $request->input('remarks');

        if ($isSubstitute && $currentUserPerson) {
            $customRemarks = ($customRemarks ? "{$customRemarks} | " : '').__('scanner.subject.messages.substitute_remark', ['name' => $currentUserPerson->name]);
        }

        $timezone = $subject->school?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $dateStr = Carbon::now($timezone)->toDateString();

        $attendance = SessionAttendance::withoutSchoolScope()->updateOrCreate(
            [
                'school_id' => $subject->school_id,
                'timetable_session_id' => $session->id,
                'person_id' => $request->input('person_id'),
                'date' => $dateStr,
            ],
            [
                'status' => $request->input('status'),
                'source' => 'teacher_mark',
                'marked_by_user_id' => $user->id,
                'substitute_teacher_id' => $substituteTeacherId,
                'remarks' => $customRemarks,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => __('scanner.subject.messages.manual_status_updated'),
            'status' => $attendance->status,
        ]);
    }
}
