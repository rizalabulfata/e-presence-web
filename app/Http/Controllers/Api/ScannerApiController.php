<?php

namespace App\Http\Controllers\Api;

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\CalendarDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\EventIngestService;
use App\Domain\Authorization\Enums\ApiPermission;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Exceptions\ActiveCardLimitExceededException;
use App\Domain\Card\Exceptions\DuplicateCardException;
use App\Domain\Card\Services\CardService;
use App\Domain\Card\Services\HashRfidUidService;
use App\Domain\Device\Models\Device;
use App\Domain\Device\Services\DeviceAuthService;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Sync\Models\SyncChange;
use App\Domain\Tenancy\Models\School;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class ScannerApiController extends Controller
{
    /**
     * Pair a scanner device with operator credentials and return a device token.
     */
    public function pair(Request $request, DeviceAuthService $authService): JsonResponse
    {
        $validated = $request->validate([
            'operator_email' => ['required', 'email'],
            'operator_password' => ['required', 'string'],
            'device_uuid' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'client_version' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::where('email', $validated['operator_email'])->first();

        if (! $user || ! Hash::check($validated['operator_password'], $user->password)) {
            return response()->json(['message' => 'Kredensial operator tidak valid.'], 401);
        }

        $canPair = $user->isSuperAdmin()
            || $user->isSchoolAdmin()
            || $user->isOperator()
            || in_array($user->role, [RoleEnum::SuperAdmin->value, RoleEnum::SchoolAdmin->value, RoleEnum::Staff->value], true)
            || $user->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::SchoolAdmin->value, RoleEnum::Staff->value])
            || $user->can('Create:Device');

        if (! $user->is_active || ! $canPair) {
            return response()->json(['message' => 'Operator tidak memiliki izin pairing perangkat.'], 403);
        }

        $schoolId = $user->school_id ?? 1;
        $school = School::find($schoolId);

        if (! $school) {
            return response()->json(['message' => 'Sekolah tidak ditemukan.'], 404);
        }

        // Locate or create device record
        $device = Device::withoutSchoolScope()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'device_uuid' => $validated['device_uuid'],
            ],
            [
                'name' => $validated['name'],
                'location' => $validated['location'] ?? null,
                'client_version' => $validated['client_version'] ?? '1.0.0',
                'type' => 'kiosk',
                'status' => 'online',
                'last_heartbeat_at' => now(),
            ]
        );

        $authData = $authService->issueToken($device);

        return response()->json([
            'message' => 'Perangkat berhasil dipasangkan.',
            'token' => $authData['token'],
            'device' => [
                'id' => $device->id,
                'device_uuid' => $device->device_uuid,
                'name' => $device->name,
                'location' => $device->location,
            ],
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'code' => $school->code,
                'timezone' => $school->timezone,
                'locale' => $school->locale,
                'rfid_pepper' => $school->rfid_pepper ?? config('app.rfid_pepper', 'schoolabsen-default-rfid-pepper'),
                'settings' => $school->settings ?? [],
            ],
        ]);
    }

    /**
     * Provide a full snapshot bootstrap for offline cache hydration.
     */
    public function bootstrap(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $school = $device->school ?? School::find($device->school_id);
        $schoolTz = $school->timezone ?? 'Asia/Jakarta';
        $today = Carbon::now($schoolTz)->toDateString();

        // 1. Active Persons
        $persons = Person::where('school_id', $device->school_id)
            ->where('status', 'active')
            ->with('classGroup:id,name')
            ->select(['id', 'school_id', 'class_group_id', 'type', 'identifier_number', 'name', 'gender', 'photo_path', 'status'])
            ->get()
            ->map(fn (Person $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'identifier_number' => $p->identifier_number,
                'class_group_id' => $p->class_group_id,
                'class_group_name' => $p->classGroup?->name,
                'gender' => $p->gender,
                'photo_url' => $p->photo_path ? asset('storage/'.$p->photo_path) : null,
            ]);

        // 2. Active Identifiers
        $identifiers = Identifier::where('school_id', $device->school_id)
            ->where('status', 'active')
            ->select(['id', 'school_id', 'person_id', 'type', 'credential_hash', 'template_data', 'quality_score'])
            ->get();

        // 3. Schedules
        $schedules = Schedule::where('school_id', $device->school_id)
            ->where('is_active', true)
            ->select(['id', 'school_id', 'grade_id', 'class_group_id', 'name', 'day_of_week', 'checkin_start', 'checkin_cutoff', 'checkin_end', 'checkout_start', 'checkout_end'])
            ->get();

        // 4. Calendar Overrides (Today and near future)
        $calendar = CalendarDay::where('school_id', $device->school_id)
            ->whereDate('date', '>=', Carbon::now($schoolTz)->subDays(1)->toDateString())
            ->whereDate('date', '<=', Carbon::now($schoolTz)->addDays(14)->toDateString())
            ->get();

        // 5. Today's attendance state
        $attendanceToday = AttendanceDay::where('school_id', $device->school_id)
            ->whereDate('date', $today)
            ->select(['person_id', 'status', 'in_time', 'out_time', 'late_minutes'])
            ->get()
            ->keyBy('person_id');

        // 6. Latest Sync Cursor
        $latestCursor = SyncChange::where('school_id', $device->school_id)->max('id') ?? 0;

        return response()->json([
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'code' => $school->code,
                'timezone' => $schoolTz,
                'rfid_pepper' => $school->rfid_pepper ?? config('app.rfid_pepper', 'schoolabsen-default-rfid-pepper'),
                'settings' => $school->settings ?? [],
            ],
            'persons' => $persons,
            'identifiers' => $identifiers,
            'schedules' => $schedules,
            'calendar' => $calendar,
            'attendance_today' => $attendanceToday,
            'cursor' => $latestCursor,
            'server_time' => Carbon::now($schoolTz)->toIso8601String(),
        ]);
    }

    /**
     * Provide delta changes since client cursor for continuous offline updates.
     */
    public function sync(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $cursor = (int) $request->query('cursor', 0);
        $limit = min((int) $request->query('limit', 100), 200);

        $changes = SyncChange::where('school_id', $device->school_id)
            ->sinceCursor($cursor, $limit + 1)
            ->get();

        $hasMore = $changes->count() > $limit;
        $items = $hasMore ? $changes->slice(0, $limit) : $changes;
        $nextCursor = $items->isNotEmpty() ? $items->last()->id : $cursor;

        return response()->json([
            'changes' => $items->values(),
            'cursor' => $nextCursor,
            'has_more' => $hasMore,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Ingest a batch of offline attendance events from the PWA outbox.
     */
    public function batchEvents(Request $request, EventIngestService $ingestService): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:50'],
            'events.*.event_uuid' => ['required', 'string'],
            'events.*.device_timestamp' => ['required', 'string'],
            'events.*.credential_hash' => ['nullable', 'string'],
            'events.*.identifier_raw' => ['nullable', 'string'],
            'events.*.scan_mode' => ['nullable', 'string'],
            'events.*.is_manual' => ['nullable', 'boolean'],
            'events.*.person_id' => ['nullable', 'integer'],
            'events.*.operator_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $results = [];

        foreach ($validated['events'] as $rawEvent) {
            $isManual = ! empty($rawEvent['is_manual']);
            $payload = [
                'client_event_id' => $rawEvent['event_uuid'],
                'credential_hash' => $rawEvent['credential_hash'] ?? null,
                'identifier_raw' => $rawEvent['identifier_raw'] ?? null,
                'scanned_at' => $rawEvent['device_timestamp'],
                'is_manual' => $isManual,
                'person_id' => $rawEvent['person_id'] ?? null,
                'operator_notes' => $rawEvent['operator_notes'] ?? null,
                'source' => $isManual ? 'manual' : 'kiosk',
            ];

            try {
                $ingestResult = $ingestService->ingest($payload, $device);

                $results[] = [
                    'event_uuid' => $rawEvent['event_uuid'],
                    'status' => $ingestResult['status'],
                    'is_idempotent_replay' => $ingestResult['is_idempotent_replay'] ?? false,
                    'reject_reason' => $ingestResult['reject_reason'] ?? null,
                    'person' => $ingestResult['person'] ?? null,
                    'clock_drift_detected' => $ingestResult['clock_drift_detected'] ?? false,
                    'clock_drift_seconds' => $ingestResult['clock_drift_seconds'] ?? null,
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'event_uuid' => $rawEvent['event_uuid'],
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        $device->update(['last_sync_at' => now()]);

        return response()->json([
            'results' => $results,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Record device health and heartbeat diagnostics.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $device->update([
            'last_heartbeat_at' => now(),
            'status' => 'online',
            'client_version' => $request->input('app_version', $device->client_version),
        ]);

        return response()->json([
            'status' => 'ok',
            'device_id' => $device->id,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Return precise server time for client clock calibration.
     */
    public function serverTime(): JsonResponse
    {
        return response()->json([
            'server_time' => now()->toIso8601String(),
            'unix_ms' => (int) (microtime(true) * 1000),
        ]);
    }

    /**
     * Register FCM Web Push token for the device.
     */
    public function pushToken(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['nullable', 'string', 'in:web,android,ios'],
        ]);

        PushToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'school_id' => $device->school_id,
                'tokenable_type' => Device::class,
                'tokenable_id' => $device->id,
                'platform' => $validated['platform'] ?? 'web',
                'device_name' => $device->name,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'Token push berhasil didaftarkan.']);
    }

    /**
     * Resolve and verify both the authenticated scanner device and operator session.
     *
     * @return array{0: Device, 1: User}
     */
    protected function resolveOperatorAndDevice(Request $request): array
    {
        // 1. Device resolution
        /** @var Device|null $device */
        $device = $request->attributes->get('device');
        if (! $device) {
            $deviceToken = $request->header('X-Device-Token');
            if ($deviceToken) {
                $device = app(DeviceAuthService::class)->verifyToken($deviceToken);
            }
        }

        if (! $device) {
            abort(response()->json(['message' => 'Perangkat scanner tidak terautentikasi.'], 401));
        }

        // 2. Operator token resolution
        $operatorToken = $request->header('X-Operator-Token');
        if (! $operatorToken && $request->bearerToken() && $request->header('X-Device-Token')) {
            $operatorToken = $request->bearerToken();
        }

        if (! $operatorToken) {
            abort(response()->json(['message' => 'Token operator diperlukan untuk pendaftaran kartu di kiosk.'], 401));
        }

        $tokenRecord = PersonalAccessToken::findToken($operatorToken);
        if (! $tokenRecord || ($tokenRecord->expires_at && $tokenRecord->expires_at->isPast())) {
            abort(response()->json(['message' => 'Sesi operator kadaluarsa atau tidak valid.'], 401));
        }

        /** @var User|null $operator */
        $operator = $tokenRecord->tokenable;
        if (! $operator || ! $operator->is_active) {
            abort(response()->json(['message' => 'Operator tidak aktif.'], 403));
        }

        // Verify ability or role
        $hasAbility = $tokenRecord->can(ApiPermission::ApiOperatorRegisterCard->value)
            || $tokenRecord->can('operator:scan')
            || $operator->isSuperAdmin()
            || $operator->isSchoolAdmin()
            || $operator->can('identifier.assign');

        if (! $hasAbility) {
            abort(response()->json(['message' => 'Operator tidak memiliki izin mendaftarkan kartu (api.operator.register_card).'], 403));
        }

        // School isolation
        if ($operator->school_id && $operator->school_id !== $device->school_id) {
            abort(response()->json(['message' => 'Operator tidak terdaftar pada sekolah perangkat ini.'], 403));
        }

        return [$device, $operator];
    }

    /**
     * Search candidate persons for card registration on kiosk (CRD-21).
     */
    public function registrationCandidates(Request $request): JsonResponse
    {
        [$device] = $this->resolveOperatorAndDevice($request);

        $query = trim((string) $request->query('q', ''));
        if (strlen($query) < 2) {
            return response()->json([
                'candidates' => [],
                'message' => 'Ketik minimal 2 karakter untuk mencari nama atau NIS/NIP.',
            ]);
        }

        $persons = Person::withoutSchoolScope()
            ->where('school_id', $device->school_id)
            ->where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('identifier_number', 'like', "%{$query}%");
            })
            ->with(['cards' => fn ($q) => $q->where('status', IdentifierStatus::Active->value), 'classGroup'])
            ->limit(20)
            ->get();

        $candidates = $persons->map(function (Person $person) {
            $activeCard = $person->cards->first();

            return [
                'id' => $person->id,
                'name' => $person->name,
                'identifier_number' => $person->identifier_number,
                'type' => $person->type,
                'class_name' => $person->classGroup?->name,
                'has_active_card' => $activeCard !== null,
                'active_card_number' => $activeCard?->card_number,
            ];
        });

        return response()->json([
            'candidates' => $candidates,
        ]);
    }

    /**
     * Assign card to person from kiosk registration mode (CRD-21).
     */
    public function registrationAssign(
        Request $request,
        CardService $cardService,
        HashRfidUidService $hashService
    ): JsonResponse {
        [$device, $operator] = $this->resolveOperatorAndDevice($request);

        $validated = $request->validate([
            'person_id' => ['required', 'integer'],
            'raw_uid' => ['required', 'string', 'min:4'],
            'card_number' => ['nullable', 'string', 'max:50'],
            'client_request_id' => ['nullable', 'string', 'max:100'],
        ]);

        $person = Person::withoutSchoolScope()
            ->where('school_id', $device->school_id)
            ->where('id', $validated['person_id'])
            ->first();

        if (! $person) {
            return response()->json(['message' => 'Warga sekolah tidak ditemukan.'], 404);
        }

        // Hash check for idempotency
        $hashData = $hashService->hash($validated['raw_uid'], school: $device->school_id);

        // Check if already assigned to this exact person (idempotent retry)
        $existingPersonCard = Identifier::withoutSchoolScope()
            ->where('school_id', $device->school_id)
            ->where('person_id', $person->id)
            ->where('credential_hash', $hashData['hash'])
            ->where('status', IdentifierStatus::Active->value)
            ->first();

        if ($existingPersonCard) {
            return response()->json([
                'status' => 'success',
                'message' => 'Kartu sudah terdaftar pada pengguna ini (idempoten).',
                'identifier_id' => $existingPersonCard->id,
                'card_number' => $existingPersonCard->card_number,
                'raw_preview' => $existingPersonCard->raw_preview,
                'assigned_at' => $existingPersonCard->assigned_at?->toIso8601String(),
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'type' => $person->type,
                ],
            ], 200);
        }

        try {
            $identifier = $cardService->assign(
                person: $person,
                rawUid: $validated['raw_uid'],
                cardNumber: $validated['card_number'] ?? null,
                channel: CardChannel::Kiosk,
                actor: $operator
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Kartu RFID berhasil didaftarkan.',
                'identifier_id' => $identifier->id,
                'card_number' => $identifier->card_number,
                'raw_preview' => $identifier->raw_preview,
                'assigned_at' => $identifier->assigned_at?->toIso8601String(),
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'type' => $person->type,
                ],
            ], 201);
        } catch (DuplicateCardException $e) {
            return response()->json([
                'code' => 'card_duplicate',
                'message' => $e->getMessage(),
            ], 409);
        } catch (ActiveCardLimitExceededException $e) {
            return response()->json([
                'code' => 'person_has_active_card',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 'registration_failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
