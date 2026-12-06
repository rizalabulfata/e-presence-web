<?php

namespace App\Http\Controllers\Api;

use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Attendance\Models\SessionAttendance;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Services\CardService;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Communication\Models\AnnouncementRead;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ParentApiController extends Controller
{
    /**
     * Resolve all guardian profiles associated with the authenticated user across schools (P4-TEN-08).
     *
     * @return Collection<int, Guardian>
     */
    protected function getGuardians(Request $request): Collection
    {
        $user = $request->user();

        if (! $user) {
            return collect();
        }

        $guardians = Guardian::withoutSchoolScope()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->phone) {
                    $q->orWhere('phone', $user->phone);
                }
                if ($user->email) {
                    $q->orWhere('email', $user->email);
                }
            })
            ->get();

        foreach ($guardians as $g) {
            if (! $g->user_id) {
                $g->update(['user_id' => $user->id]);
            }
        }

        return $guardians;
    }

    /**
     * Resolve the primary or first authenticated guardian model.
     */
    protected function getGuardian(Request $request): ?Guardian
    {
        return $this->getGuardians($request)->first();
    }

    /**
     * Resolve a child belonging to any of the user's guardian profiles (P4-TEN-08).
     */
    protected function getChildForGuardian(Request $request, int $childId): ?Person
    {
        $guardians = $this->getGuardians($request);

        if ($guardians->isEmpty()) {
            return null;
        }

        $guardianIds = $guardians->pluck('id')->all();

        return Person::withoutSchoolScope()
            ->whereHas('guardians', fn ($q) => $q->withoutSchoolScope()->whereIn('guardians.id', $guardianIds))
            ->find($childId);
    }

    /**
     * Get children linked to the authenticated guardian across all schools (P4-TEN-08).
     */
    public function children(Request $request): JsonResponse
    {
        $guardians = $this->getGuardians($request);

        if ($guardians->isEmpty()) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $guardianIds = $guardians->pluck('id')->all();

        $children = Person::withoutSchoolScope()
            ->whereHas('guardians', fn ($q) => $q->withoutSchoolScope()->whereIn('guardians.id', $guardianIds))
            ->with(['classGroup:id,name', 'school:id,name,code,timezone'])
            ->get()
            ->map(fn (Person $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'identifier_number' => $p->identifier_number,
                'gender' => $p->gender,
                'photo_url' => $p->photo_path ? asset('storage/'.$p->photo_path) : null,
                'status' => $p->status,
                'is_primary' => true,
                'class_group' => $p->classGroup ? [
                    'id' => $p->classGroup->id,
                    'name' => $p->classGroup->name,
                ] : null,
                'school' => $p->school ? [
                    'id' => $p->school->id,
                    'name' => $p->school->name,
                    'code' => $p->school->code,
                ] : null,
            ]);

        return response()->json(['children' => $children]);
    }

    /**
     * Get today's attendance status for a specific child.
     */
    public function today(Request $request, int $childId): JsonResponse
    {
        $child = $this->getChildForGuardian($request, $childId);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $school = $child->school ?? School::find($child->school_id);
        $schoolTz = $school->timezone ?? 'Asia/Jakarta';
        $now = Carbon::now($schoolTz);
        $today = $now->toDateString();

        $attendance = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('person_id', $child->id)
            ->whereDate('date', $today)
            ->with([
                'firstInEvent:id,scanned_at,device_id',
                'firstInEvent.device:id,name,location',
                'lastOutEvent:id,scanned_at,device_id',
                'lastOutEvent.device:id,name,location',
            ])
            ->first();

        $subjectAttendances = $this->getChildSubjectAttendancesForDate($child, $now);

        return response()->json([
            'child' => [
                'id' => $child->id,
                'name' => $child->name,
                'identifier_number' => $child->identifier_number,
            ],
            'date' => $today,
            'attendance' => $attendance ? [
                'status' => $attendance->status,
                'in_time' => $attendance->in_time?->format('H:i:s'),
                'out_time' => $attendance->out_time?->format('H:i:s'),
                'late_minutes' => $attendance->late_minutes,
                'early_departure_minutes' => $attendance->early_departure_minutes ?? 0,
                'notes' => $attendance->notes,
                'in_gate' => $attendance->firstInEvent?->device?->name,
                'out_gate' => $attendance->lastOutEvent?->device?->name,
            ] : [
                'status' => 'not_yet_scanned',
                'in_time' => null,
                'out_time' => null,
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'notes' => null,
                'in_gate' => null,
                'out_gate' => null,
            ],
            'subject_attendances' => $subjectAttendances,
        ]);
    }

    /**
     * Get the weekly timetable schedule for a specific child, merged with today's session attendance status.
     */
    public function schedule(Request $request, int $childId): JsonResponse
    {
        $child = $this->getChildForGuardian($request, $childId);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $child->loadMissing('classGroup:id,name', 'school:id,timezone');
        $schoolTz = $child->school?->timezone ?? 'Asia/Jakarta';
        $now = Carbon::now($schoolTz);
        $today = $now->toDateString();
        $todayDayOfWeek = $now->dayOfWeekIso;

        $sessions = collect();

        if ($child->class_group_id) {
            $todaySessionAttendances = SessionAttendance::withoutSchoolScope()
                ->where('school_id', $child->school_id)
                ->where('person_id', $child->id)
                ->whereDate('date', $today)
                ->with('substituteTeacher:id,name')
                ->get()
                ->keyBy('timetable_session_id');

            $sessions = TimetableSession::withoutSchoolScope()
                ->where('school_id', $child->school_id)
                ->where('class_group_id', $child->class_group_id)
                ->where('is_active', true)
                ->with(['subject:id,code,name', 'teacher:id,name'])
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(function (TimetableSession $s) use ($todayDayOfWeek, $todaySessionAttendances, $schoolTz) {
                    $att = $s->day_of_week === $todayDayOfWeek ? $todaySessionAttendances->get($s->id) : null;

                    return [
                        'session_id' => $s->id,
                        'day_of_week' => $s->day_of_week,
                        'subject_id' => $s->subject_id,
                        'subject_code' => $s->subject?->code,
                        'subject_name' => $s->subject?->name,
                        'teacher_name' => $s->teacher?->name,
                        'substitute_teacher_name' => $att?->substituteTeacher?->name,
                        'start_time' => substr((string) $s->start_time, 0, 5),
                        'end_time' => substr((string) $s->end_time, 0, 5),
                        'room' => $s->room,
                        'today_status' => $s->day_of_week === $todayDayOfWeek ? ($att?->status ?? 'unmarked') : null,
                        'today_source' => $att?->source,
                        'today_remarks' => $att?->remarks,
                        'today_recorded_at' => $att?->updated_at?->copy()->setTimezone($schoolTz)->format('H:i'),
                    ];
                });
        }

        return response()->json([
            'child' => [
                'id' => $child->id,
                'name' => $child->name,
                'identifier_number' => $child->identifier_number,
                'class_group' => $child->classGroup ? [
                    'id' => $child->classGroup->id,
                    'name' => $child->classGroup->name,
                ] : null,
            ],
            'today' => $today,
            'today_day_of_week' => $todayDayOfWeek,
            'sessions' => $sessions->values(),
        ]);
    }

    /**
     * Resolve today's timetable sessions merged with recorded SessionAttendance for a child.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getChildSubjectAttendancesForDate(Person $child, Carbon $date): array
    {
        if (! $child->class_group_id) {
            return [];
        }

        $dateStr = $date->toDateString();
        $dayOfWeek = $date->dayOfWeekIso;
        $tz = $date->getTimezone()->getName();

        $sessions = TimetableSession::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('class_group_id', $child->class_group_id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->with(['subject:id,code,name', 'teacher:id,name'])
            ->orderBy('start_time')
            ->get();

        if ($sessions->isEmpty()) {
            return [];
        }

        $recorded = SessionAttendance::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('person_id', $child->id)
            ->whereDate('date', $dateStr)
            ->with('substituteTeacher:id,name')
            ->get()
            ->keyBy('timetable_session_id');

        return $sessions->map(function (TimetableSession $s) use ($recorded, $tz) {
            $att = $recorded->get($s->id);

            return [
                'session_id' => $s->id,
                'subject_id' => $s->subject_id,
                'subject_code' => $s->subject?->code,
                'subject_name' => $s->subject?->name,
                'teacher_name' => $s->teacher?->name,
                'substitute_teacher_name' => $att?->substituteTeacher?->name,
                'start_time' => substr((string) $s->start_time, 0, 5),
                'end_time' => substr((string) $s->end_time, 0, 5),
                'room' => $s->room,
                'status' => $att?->status ?? 'unmarked',
                'source' => $att?->source,
                'remarks' => $att?->remarks,
                'recorded_at' => $att?->updated_at?->copy()->setTimezone($tz)->format('H:i'),
            ];
        })->values()->all();
    }

    /**
     * Get attendance history and statistics within a date range.
     */
    public function attendanceHistory(Request $request, int $childId): JsonResponse
    {
        $child = $this->getChildForGuardian($request, $childId);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $school = $child->school ?? School::find($child->school_id);
        $schoolTz = $school->timezone ?? 'Asia/Jakarta';

        $from = $request->query('from', Carbon::now($schoolTz)->startOfMonth()->toDateString());
        $to = $request->query('to', Carbon::now($schoolTz)->endOfMonth()->toDateString());

        $records = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('person_id', $child->id)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->orderBy('date', 'desc')
            ->get()
            ->map(fn (AttendanceDay $d) => [
                'date' => $d->date->toDateString(),
                'status' => $d->status,
                'in_time' => $d->in_time?->format('H:i:s'),
                'out_time' => $d->out_time?->format('H:i:s'),
                'late_minutes' => $d->late_minutes,
                'early_departure_minutes' => $d->early_departure_minutes ?? 0,
                'notes' => $d->notes,
            ]);

        $summary = [
            'total_days' => $records->count(),
            'present_count' => $records->where('status', 'present')->count(),
            'late_count' => $records->where('status', 'late')->count(),
            'sick_count' => $records->where('status', 'sick')->count(),
            'excused_count' => $records->where('status', 'excused')->count(),
            'absent_count' => $records->where('status', 'absent')->count(),
        ];

        return response()->json([
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'records' => $records,
        ]);
    }

    /**
     * Catch-up delta feed of recent events and leave decisions for mobile app.
     */
    public function updates(Request $request): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $childIds = $guardian->persons()->pluck('persons.id')->toArray();
        $since = $request->query('since', Carbon::now()->subDays(7)->toIso8601String());

        $attendances = AttendanceDay::withoutSchoolScope()
            ->whereIn('person_id', $childIds)
            ->where('updated_at', '>=', $since)
            ->orderBy('updated_at', 'desc')
            ->get();

        $leaves = LeaveRequest::withoutSchoolScope()
            ->where('guardian_id', $guardian->id)
            ->where('updated_at', '>=', $since)
            ->orderBy('updated_at', 'desc')
            ->get();

        $subjectAttendances = SessionAttendance::withoutSchoolScope()
            ->whereIn('person_id', $childIds)
            ->where('updated_at', '>=', $since)
            ->with(['session.subject:id,code,name', 'substituteTeacher:id,name'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn (SessionAttendance $sa) => [
                'id' => $sa->id,
                'person_id' => $sa->person_id,
                'timetable_session_id' => $sa->timetable_session_id,
                'date' => $sa->date?->toDateString(),
                'status' => $sa->status,
                'source' => $sa->source,
                'remarks' => $sa->remarks,
                'subject_name' => $sa->session?->subject?->name,
                'subject_code' => $sa->session?->subject?->code,
                'substitute_teacher_name' => $sa->substituteTeacher?->name,
                'updated_at' => $sa->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'attendances' => $attendances,
            'subject_attendances' => $subjectAttendances,
            'leaves' => $leaves,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Submit an idempotent student leave request (permohonan izin/sakit).
     */
    public function storeLeaveRequest(Request $request): JsonResponse
    {
        if (! $request->filled('person_id') && $request->filled('child_id')) {
            $request->merge(['person_id' => $request->input('child_id')]);
        }

        $rawType = $request->input('type');
        if ($rawType === 'permission') {
            $request->merge(['type' => 'permit']);
        } elseif ($rawType === 'other') {
            $request->merge(['type' => 'excused']);
        }

        $validated = $request->validate([
            'person_id' => ['required', 'integer'],
            'client_request_id' => ['nullable', 'string'],
            'type' => ['required', 'string', 'in:sick,excused,permit'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $child = $this->getChildForGuardian($request, $validated['person_id']);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terdaftar pada akun wali ini.'], 403);
        }

        $guardianIds = $this->getGuardians($request)->pluck('id')->all();
        $guardian = $child->guardians()->whereIn('guardians.id', $guardianIds)->first() ?? $this->getGuardian($request);

        $clientRequestId = $validated['client_request_id'] ?? (string) Str::uuid();

        // Idempotency check
        $existing = LeaveRequest::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('client_request_id', $clientRequestId)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Permohonan izin sudah pernah diajukan (idempotent replay).',
                'leave_request' => $existing,
            ]);
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave_attachments', 'public');
        }

        $leave = LeaveRequest::create([
            'school_id' => $child->school_id,
            'person_id' => $child->id,
            'guardian_id' => $guardian->id,
            'client_request_id' => $clientRequestId,
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Permohonan izin berhasil diajukan.',
            'leave_request' => $leave,
        ], 201);
    }

    /**
     * List leave requests submitted by this guardian.
     */
    public function leaveRequests(Request $request): JsonResponse
    {
        $guardianIds = $this->getGuardians($request)->pluck('id')->all();

        if (empty($guardianIds)) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $leaves = LeaveRequest::withoutSchoolScope()
            ->whereIn('guardian_id', $guardianIds)
            ->with('person:id,name,identifier_number')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json(['leave_requests' => $leaves]);
    }

    /**
     * Cancel a pending leave request.
     */
    public function cancelLeaveRequest(Request $request, int $id): JsonResponse
    {
        $guardianIds = $this->getGuardians($request)->pluck('id')->all();

        if (empty($guardianIds)) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $leave = LeaveRequest::withoutSchoolScope()
            ->where('id', $id)
            ->whereIn('guardian_id', $guardianIds)
            ->first();

        if (! $leave) {
            return response()->json(['message' => 'Permohonan izin tidak ditemukan.'], 404);
        }

        if ($leave->status !== 'pending') {
            return response()->json(['message' => 'Permohonan izin yang sudah diproses tidak dapat dibatalkan.'], 422);
        }

        $leave->delete();

        return response()->json(['message' => 'Permohonan izin berhasil dibatalkan.']);
    }

    /**
     * Register FCM push token for this guardian.
     */
    public function registerDevice(Request $request): JsonResponse
    {
        $guardian = $this->getGuardian($request);
        $user = $request->user();

        if (! $guardian && ! $user) {
            return response()->json(['message' => 'Profil pengguna tidak ditemukan.'], 403);
        }

        $tokenableType = $guardian ? Guardian::class : User::class;
        $tokenableId = $guardian ? $guardian->id : $user->id;
        $schoolId = $guardian ? $guardian->school_id : $user->school_id;

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['required', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:10'],
        ]);

        PushToken::withoutSchoolScope()->updateOrCreate(
            ['token' => $validated['token']],
            [
                'school_id' => $schoolId,
                'tokenable_type' => $tokenableType,
                'tokenable_id' => $tokenableId,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'locale' => $validated['locale'] ?? ($user?->locale ?? 'id'),
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'Perangkat push berhasil didaftarkan.']);
    }

    /**
     * Unregister FCM push token.
     */
    public function unregisterDevice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        PushToken::where('token', $validated['token'])->update(['is_active' => false]);

        return response()->json(['message' => 'Perangkat push berhasil dinonaktifkan.']);
    }

    /**
     * List announcements targeted at the guardian's enrolled children across schools.
     */
    public function announcements(Request $request): JsonResponse
    {
        $guardians = $this->getGuardians($request);

        if ($guardians->isEmpty()) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $guardianIds = $guardians->pluck('id')->all();

        $children = Person::withoutSchoolScope()
            ->whereHas('guardians', fn ($q) => $q->withoutSchoolScope()->whereIn('guardians.id', $guardianIds))
            ->with('classGroup')
            ->get();

        $schoolIds = $children->pluck('school_id')->unique()->all();
        $classIds = $children->pluck('class_group_id')->filter()->unique()->toArray();
        $gradeIds = $children->pluck('classGroup.grade_id')->filter()->unique()->toArray();

        $announcements = Announcement::withoutSchoolScope()
            ->whereIn('school_id', $schoolIds)
            ->where('status', 'sent')
            ->where(function ($q) use ($classIds, $gradeIds) {
                $q->where('target_type', 'all')
                    ->orWhere(function ($gq) use ($gradeIds) {
                        $gq->where('target_type', 'grade')->whereIn('target_id', $gradeIds);
                    })
                    ->orWhere(function ($cq) use ($classIds) {
                        $cq->where('target_type', 'class')->whereIn('target_id', $classIds);
                    });
            })
            ->with(['reads' => fn ($q) => $q->whereIn('guardian_id', $guardianIds)])
            ->orderBy('published_at', 'desc')
            ->limit(30)
            ->get()
            ->map(fn ($ann) => [
                'id' => $ann->id,
                'title' => $ann->title,
                'content' => $ann->content,
                'target_type' => $ann->target_type,
                'published_at' => $ann->published_at?->toIso8601String(),
                'is_read' => $ann->reads->isNotEmpty(),
            ]);

        return response()->json(['data' => $announcements]);
    }

    /**
     * Mark an announcement as read by the guardian.
     */
    public function markAnnouncementRead(Request $request, int $id): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $read = AnnouncementRead::firstOrCreate([
            'announcement_id' => $id,
            'guardian_id' => $guardian->id,
        ], [
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'read_at' => $read->read_at?->toIso8601String() ?? now()->toIso8601String(),
        ]);
    }

    /**
     * Staff self-view attendance endpoint (P2-PAPI-02).
     */
    public function staffAttendance(Request $request): JsonResponse
    {
        $user = $request->user();

        $staffPerson = Person::withoutSchoolScope()
            ->where('user_id', $user->id)
            ->whereIn('type', ['teacher', 'staff'])
            ->first();

        if (! $staffPerson) {
            return response()->json(['message' => 'Profil staf/guru tidak ditemukan.'], 403);
        }

        $today = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $staffPerson->school_id)
            ->where('person_id', $staffPerson->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        $recentRecords = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $staffPerson->school_id)
            ->where('person_id', $staffPerson->id)
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get()
            ->map(fn ($rec) => [
                'date' => $rec->date->toDateString(),
                'status' => $rec->status,
                'in_time' => $rec->in_time?->toTimeString(),
                'out_time' => $rec->out_time?->toTimeString(),
                'late_minutes' => $rec->late_minutes,
            ]);

        return response()->json([
            'person' => [
                'id' => $staffPerson->id,
                'name' => $staffPerson->name,
                'identifier_number' => $staffPerson->identifier_number,
                'type' => $staffPerson->type,
            ],
            'today' => $today ? [
                'date' => $today->date->toDateString(),
                'status' => $today->status,
                'in_time' => $today->in_time?->toTimeString(),
                'out_time' => $today->out_time?->toTimeString(),
                'late_minutes' => $today->late_minutes,
            ] : null,
            'history' => $recentRecords,
        ]);
    }

    /**
     * Get biometric consent status for all children of the guardian (P3-PAPI-01).
     */
    public function consents(Request $request): JsonResponse
    {
        $guardians = $this->getGuardians($request);

        if ($guardians->isEmpty()) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $guardianIds = $guardians->pluck('id')->all();

        $children = Person::withoutSchoolScope()
            ->whereHas('guardians', fn ($q) => $q->withoutSchoolScope()->whereIn('guardians.id', $guardianIds))
            ->with(['classGroup', 'school:id,name,code'])
            ->get();

        $consents = BiometricConsent::withoutSchoolScope()
            ->whereIn('person_id', $children->pluck('id'))
            ->get()
            ->keyBy('person_id');

        $data = $children->map(function ($child) use ($consents) {
            $c = $consents->get($child->id);

            return [
                'child_id' => $child->id,
                'name' => $child->name,
                'identifier_number' => $child->identifier_number,
                'class_name' => $child->classGroup?->name,
                'school' => $child->school ? [
                    'id' => $child->school->id,
                    'name' => $child->school->name,
                    'code' => $child->school->code,
                ] : null,
                'consent' => $c ? [
                    'status' => $c->status,
                    'scope' => $c->scope,
                    'granted_at' => $c->granted_at?->toIso8601String(),
                    'revoked_at' => $c->revoked_at?->toIso8601String(),
                    'is_active' => $c->isActive(),
                ] : [
                    'status' => 'pending',
                    'scope' => 'all',
                    'granted_at' => null,
                    'revoked_at' => null,
                    'is_active' => false,
                ],
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Grant biometric consent for a child (P3-PAPI-01).
     */
    public function grantBiometricConsent(
        Request $request,
        int $childId,
        BiometricConsentService $service
    ): JsonResponse {
        $child = $this->getChildForGuardian($request, $childId);

        if (! $child) {
            return response()->json(['message' => 'Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $guardianIds = $this->getGuardians($request)->pluck('id')->all();
        $guardian = $child->guardians()->whereIn('guardians.id', $guardianIds)->first();

        $validated = $request->validate([
            'scope' => ['nullable', 'string', 'in:all,fingerprint,face'],
        ]);

        $scope = $validated['scope'] ?? 'all';

        $consent = $service->grantConsent($child, $guardian, $scope, null, [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $request->user()?->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Persetujuan biometrik berhasil diberikan.',
            'consent' => [
                'status' => $consent->status,
                'scope' => $consent->scope,
                'granted_at' => $consent->granted_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Revoke biometric consent for a child (P3-PAPI-01 & P3-DOM-02).
     */
    public function revokeBiometricConsent(
        Request $request,
        int $childId,
        BiometricConsentService $service
    ): JsonResponse {
        $child = $this->getChildForGuardian($request, $childId);

        if (! $child) {
            return response()->json(['message' => 'Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $guardianIds = $this->getGuardians($request)->pluck('id')->all();
        $guardian = $child->guardians()->whereIn('guardians.id', $guardianIds)->first();

        $reason = $request->input('reason', 'Dicabut oleh wali murid via aplikasi');

        $consent = $service->revokeConsent($child, $guardian, $reason, [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $request->user()?->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Persetujuan biometrik telah dicabut dan data template biometrik telah dihapus dari sistem.',
            'consent' => [
                'status' => $consent->status,
                'revoked_at' => $consent->revoked_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Get RFID card status for a child (CRD-30 / F4-20).
     */
    public function childCards(Request $request, int $id): JsonResponse
    {
        $child = $this->getChildForGuardian($request, $id);

        if (! $child) {
            return response()->json(['message' => 'Data anak tidak ditemukan atau bukan dalam perwalian Anda.'], 404);
        }

        $cards = Identifier::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('person_id', $child->id)
            ->where('type', 'rfid_card')
            ->orderByDesc('assigned_at')
            ->get()
            ->map(fn (Identifier $c) => [
                'id' => $c->id,
                'card_number' => $c->card_number,
                'status' => $c->status,
                'assigned_at' => $c->assigned_at?->toIso8601String(),
                'status_changed_at' => $c->status_changed_at?->toIso8601String(),
                'status_reason' => $c->status_reason,
            ]);

        $activeCard = $cards->firstWhere('status', IdentifierStatus::Active->value);
        $suspendedCard = $cards->firstWhere('status', IdentifierStatus::Suspended->value);

        $currentStatus = $activeCard
            ? IdentifierStatus::Active->value
            : ($suspendedCard ? IdentifierStatus::Suspended->value : ($cards->first()['status'] ?? 'none'));

        return response()->json([
            'child_id' => $child->id,
            'child_name' => $child->name,
            'has_card' => $cards->isNotEmpty(),
            'current_status' => $currentStatus,
            'cards' => $cards,
        ]);
    }

    /**
     * Report a lost or misplaced card by guardian (CRD-31, CRD-32 / F4-21).
     * Idempotent based on client_request_id.
     */
    public function reportLostCard(
        Request $request,
        int $id,
        CardService $cardService
    ): JsonResponse {
        $child = $this->getChildForGuardian($request, $id);

        if (! $child) {
            return response()->json(['message' => 'Data anak tidak ditemukan atau bukan dalam perwalian Anda.'], 404);
        }

        $validated = $request->validate([
            'client_request_id' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $guardianIds = $this->getGuardians($request)->pluck('id')->all();
        $guardian = $child->guardians()->whereIn('guardians.id', $guardianIds)->first();

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan untuk siswa ini.'], 403);
        }

        // Idempotency check: if client_request_id was already processed, return existing report
        $existingReport = CardReport::withoutSchoolScope()
            ->where('client_request_id', $validated['client_request_id'])
            ->first();

        if ($existingReport) {
            return response()->json([
                'status' => 'success',
                'message' => 'Laporan kartu hilang sudah diterima sebelumnya (idempoten).',
                'report' => [
                    'id' => $existingReport->id,
                    'client_request_id' => $existingReport->client_request_id,
                    'status' => $existingReport->status,
                    'reported_at' => $existingReport->created_at->toIso8601String(),
                ],
                'next_steps' => 'Kartu telah dinonaktifkan sementara. Siswa tetap dapat hadir ke sekolah melalui presensi manual di pos gerbang scanner. Silakan hubungi staf tata usaha sekolah untuk pengaktifan kembali atau kartu baru.',
            ], 200);
        }

        // Locate active RFID card for child
        $activeCard = Identifier::withoutSchoolScope()
            ->where('school_id', $child->school_id)
            ->where('person_id', $child->id)
            ->where('type', 'rfid_card')
            ->where('status', IdentifierStatus::Active->value)
            ->first();

        if (! $activeCard) {
            // Check if card is already suspended
            $suspendedCard = Identifier::withoutSchoolScope()
                ->where('school_id', $child->school_id)
                ->where('person_id', $child->id)
                ->where('type', 'rfid_card')
                ->where('status', IdentifierStatus::Suspended->value)
                ->first();

            if ($suspendedCard) {
                // Record report for the already suspended card
                $report = CardReport::withoutSchoolScope()->create([
                    'school_id' => $child->school_id,
                    'identifier_id' => $suspendedCard->id,
                    'reported_by_guardian_id' => $guardian->id,
                    'client_request_id' => $validated['client_request_id'],
                    'reason' => $validated['reason'] ?? 'Dilaporkan hilang oleh wali murid',
                    'status' => 'open',
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Laporan tercatat. Kartu saat ini sudah dalam status ditangguhkan.',
                    'report' => [
                        'id' => $report->id,
                        'client_request_id' => $report->client_request_id,
                        'status' => $report->status,
                        'reported_at' => $report->created_at->toIso8601String(),
                    ],
                    'next_steps' => 'Kartu dalam status ditangguhkan. Siswa tetap dapat melakukan presensi manual melalui pos gerbang operator sekolah.',
                ], 200);
            }

            return response()->json([
                'message' => 'Anak tidak memiliki kartu RFID aktif yang dapat dilaporkan.',
            ], 422);
        }

        $reason = $validated['reason'] ?? 'Dilaporkan hilang oleh wali murid via aplikasi';

        // Suspend the card atomically
        $cardService->suspend(
            identifier: $activeCard,
            reason: $reason,
            channel: CardChannel::ParentReport,
            actor: $request->user()
        );

        $report = CardReport::withoutSchoolScope()->create([
            'school_id' => $child->school_id,
            'identifier_id' => $activeCard->id,
            'reported_by_guardian_id' => $guardian->id,
            'client_request_id' => $validated['client_request_id'],
            'reason' => $reason,
            'status' => 'open',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil dilaporkan dan ditangguhkan sementara demi keamanan.',
            'report' => [
                'id' => $report->id,
                'client_request_id' => $report->client_request_id,
                'status' => $report->status,
                'reported_at' => $report->created_at->toIso8601String(),
            ],
            'next_steps' => 'Kartu telah dinonaktifkan sementara. Siswa tetap dapat masuk sekolah dengan presensi manual di pos gerbang scanner. Kunjungi tata usaha sekolah untuk pengaktifan kembali atau penerbitan kartu pengganti.',
        ], 201);
    }
}
