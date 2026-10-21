<?php

namespace App\Http\Controllers\Api;

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Communication\Models\Announcement;
use App\Domain\Communication\Models\AnnouncementRead;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ParentApiController extends Controller
{
    /**
     * Resolve the authenticated guardian model.
     */
    protected function getGuardian(Request $request): ?Guardian
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        $guardian = $user->guardian ?? Guardian::withoutSchoolScope()->where('user_id', $user->id)->first();

        if (! $guardian && $user->phone) {
            $guardian = Guardian::withoutSchoolScope()->where('phone', $user->phone)->first();
            if ($guardian && ! $guardian->user_id) {
                $guardian->update(['user_id' => $user->id]);
            }
        }

        if (! $guardian && $user->email) {
            $guardian = Guardian::withoutSchoolScope()->where('email', $user->email)->first();
            if ($guardian && ! $guardian->user_id) {
                $guardian->update(['user_id' => $user->id]);
            }
        }

        return $guardian;
    }

    /**
     * Get children linked to the authenticated guardian.
     */
    public function children(Request $request): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $children = $guardian->persons()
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
                'is_primary' => (bool) ($p->pivot->is_primary ?? true),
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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $child = $guardian->persons()->find($childId);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terhubung dengan akun Anda.'], 403);
        }

        $school = $child->school ?? School::find($child->school_id);
        $today = Carbon::now($school->timezone ?? 'Asia/Jakarta')->toDateString();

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
                'in_gate' => $attendance->firstInEvent?->device?->name,
                'out_gate' => $attendance->lastOutEvent?->device?->name,
            ] : [
                'status' => 'not_yet_scanned',
                'in_time' => null,
                'out_time' => null,
                'late_minutes' => 0,
                'in_gate' => null,
                'out_gate' => null,
            ],
        ]);
    }

    /**
     * Get attendance history and statistics within a date range.
     */
    public function attendanceHistory(Request $request, int $childId): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $child = $guardian->persons()->find($childId);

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

        return response()->json([
            'attendances' => $attendances,
            'leaves' => $leaves,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Submit an idempotent student leave request (permohonan izin/sakit).
     */
    public function storeLeaveRequest(Request $request): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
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

        $child = $guardian->persons()->find($validated['person_id']);

        if (! $child) {
            return response()->json(['message' => 'Akses ditolak. Siswa tidak terdaftar pada akun wali ini.'], 403);
        }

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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $leaves = LeaveRequest::withoutSchoolScope()
            ->where('guardian_id', $guardian->id)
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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $leave = LeaveRequest::withoutSchoolScope()
            ->where('id', $id)
            ->where('guardian_id', $guardian->id)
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

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['required', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:10'],
        ]);

        PushToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'school_id' => $guardian->school_id,
                'tokenable_type' => Guardian::class,
                'tokenable_id' => $guardian->id,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'locale' => $validated['locale'] ?? 'id',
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
     * List announcements targeted at the guardian's enrolled children.
     */
    public function announcements(Request $request): JsonResponse
    {
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $children = $guardian->persons()->with('classGroup')->get();
        $classIds = $children->pluck('class_group_id')->filter()->unique()->toArray();
        $gradeIds = $children->pluck('classGroup.grade_id')->filter()->unique()->toArray();

        $announcements = Announcement::withoutSchoolScope()
            ->where('school_id', $guardian->school_id)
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
            ->with(['reads' => fn ($q) => $q->where('guardian_id', $guardian->id)])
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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $children = $guardian->persons()->with(['classGroup'])->get();

        $consents = BiometricConsent::withoutSchoolScope()
            ->where('school_id', $guardian->school_id)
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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $child = $guardian->persons()->find($childId);

        if (! $child) {
            return response()->json(['message' => 'Siswa tidak terhubung dengan akun Anda.'], 403);
        }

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
        $guardian = $this->getGuardian($request);

        if (! $guardian) {
            return response()->json(['message' => 'Profil wali tidak ditemukan.'], 403);
        }

        $child = $guardian->persons()->find($childId);

        if (! $child) {
            return response()->json(['message' => 'Siswa tidak terhubung dengan akun Anda.'], 403);
        }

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
}
