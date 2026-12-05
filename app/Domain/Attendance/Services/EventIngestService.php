<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Contracts\IdentifierHasher;
use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class EventIngestService
{
    public function __construct(
        protected IdentifierHasher $hasher,
        protected RfidNormalizer $normalizer,
        protected ScheduleResolver $scheduleResolver,
        protected AttendanceRuleEngine $ruleEngine,
        protected AttendanceDayProjector $dayProjector,
        protected int $driftAnomalyThresholdSeconds = 300,
        protected ?AnomalyDetectionService $anomalyService = null,
    ) {}

    protected function getAnomalyService(): AnomalyDetectionService
    {
        return $this->anomalyService ??= app(AnomalyDetectionService::class);
    }

    /**
     * Ingest an attendance scan event idempotently and transactionally.
     *
     * @param  array{
     *     client_event_id: string,
     *     identifier_raw?: string,
     *     credential_hash?: string,
     *     scanned_at: string,
     *     source?: string
     * }  $payload
     * @return array<string, mixed>
     */
    public function ingest(array $payload, Device $device): array
    {
        $schoolId = $device->school_id;
        app(CurrentSchool::class)->set($schoolId);
        $clientEventId = $payload['client_event_id'];

        // 1. Idempotency Check: Return existing event if already processed
        $existing = AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('client_event_id', $clientEventId)
            ->first();

        if ($existing) {
            return [
                'client_event_id' => $existing->client_event_id,
                'status' => $existing->status,
                'is_idempotent_replay' => true,
                'reject_reason' => $existing->reject_reason,
                'person' => $existing->person ? [
                    'id' => $existing->person->id,
                    'name' => $existing->person->name,
                    'type' => $existing->person->type,
                ] : null,
            ];
        }

        // 2. School Context & Timezone
        $school = $device->school;
        $tz = $school?->timezone ?? config('app.timezone', 'Asia/Jakarta');
        $scannedAt = CarbonImmutable::parse($payload['scanned_at'])->setTimezone($tz);
        $now = CarbonImmutable::now($tz);
        $driftSeconds = (int) $now->diffInSeconds($scannedAt, false);
        $isDriftAnomaly = abs($driftSeconds) > $this->driftAnomalyThresholdSeconds;

        // 3. Normalization & Hashing
        $pepper = $school?->rfid_pepper;

        if (! empty($payload['identifier_raw'])) {
            $normalized = $this->normalizer->normalize($payload['identifier_raw']);
            $credHash = $this->hasher->hash($normalized, $pepper);
        } else {
            $credHash = (string) ($payload['credential_hash'] ?? '');
        }

        // 4. Resolve Identifier & Person
        $isManual = ! empty($payload['is_manual']) && ! empty($payload['person_id']);
        $isUsedAfterBlockSync = false;

        if ($isManual) {
            $person = Person::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->find($payload['person_id']);

            if (! $person) {
                $rejectedEvent = AttendanceEvent::create([
                    'school_id' => $schoolId,
                    'device_id' => $device->id,
                    'client_event_id' => $clientEventId,
                    'credential_hash' => 'MANUAL_UNKNOWN',
                    'scanned_at' => $scannedAt,
                    'received_at' => $now,
                    'device_drift_seconds' => $driftSeconds,
                    'status' => 'rejected',
                    'reject_reason' => 'person_not_found',
                    'source' => 'manual',
                    'raw_payload' => ['drift_anomaly' => $isDriftAnomaly, 'manual' => true],
                ]);

                return [
                    'client_event_id' => $rejectedEvent->client_event_id,
                    'status' => 'rejected',
                    'reject_reason' => 'person_not_found',
                    'person' => null,
                ];
            }

            if ($person->status !== 'active') {
                $rejectedEvent = AttendanceEvent::create([
                    'school_id' => $schoolId,
                    'device_id' => $device->id,
                    'person_id' => $person->id,
                    'client_event_id' => $clientEventId,
                    'credential_hash' => 'MANUAL_INACTIVE_'.$person->id,
                    'scanned_at' => $scannedAt,
                    'received_at' => $now,
                    'device_drift_seconds' => $driftSeconds,
                    'status' => 'rejected',
                    'reject_reason' => 'person_inactive',
                    'source' => 'manual',
                    'raw_payload' => ['drift_anomaly' => $isDriftAnomaly, 'manual' => true],
                ]);

                return [
                    'client_event_id' => $rejectedEvent->client_event_id,
                    'status' => 'rejected',
                    'reject_reason' => 'person_inactive',
                    'person' => [
                        'id' => $person->id,
                        'name' => $person->name,
                    ],
                ];
            }

            $credHash = 'MANUAL_PERSON_'.$person->id;
            $identifier = null;
        } else {
            $identifier = Identifier::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('credential_hash', $credHash)
                ->with('person')
                ->latest('id')
                ->first();

            if (! $identifier) {
                $rejectedEvent = AttendanceEvent::create([
                    'school_id' => $schoolId,
                    'device_id' => $device->id,
                    'client_event_id' => $clientEventId,
                    'credential_hash' => $credHash,
                    'scanned_at' => $scannedAt,
                    'received_at' => $now,
                    'device_drift_seconds' => $driftSeconds,
                    'status' => 'rejected',
                    'reject_reason' => 'unrecognized_credential',
                    'source' => $payload['source'] ?? 'kiosk',
                    'raw_payload' => ['drift_anomaly' => $isDriftAnomaly],
                ]);

                $this->getAnomalyService()->inspect($rejectedEvent, $device);

                $this->checkUnknownCardThresholdAlert($schoolId, $now);

                return [
                    'client_event_id' => $rejectedEvent->client_event_id,
                    'status' => 'rejected',
                    'reject_reason' => 'unrecognized_credential',
                    'person' => null,
                ];
            }

            if (! $identifier->person || $identifier->status === IdentifierStatus::Unassigned->value) {
                $rejectedEvent = AttendanceEvent::create([
                    'school_id' => $schoolId,
                    'device_id' => $device->id,
                    'identifier_id' => $identifier->id,
                    'client_event_id' => $clientEventId,
                    'credential_hash' => $credHash,
                    'scanned_at' => $scannedAt,
                    'received_at' => $now,
                    'device_drift_seconds' => $driftSeconds,
                    'status' => 'rejected',
                    'reject_reason' => 'card_unassigned',
                    'source' => $payload['source'] ?? 'kiosk',
                    'raw_payload' => ['drift_anomaly' => $isDriftAnomaly],
                ]);

                $this->getAnomalyService()->inspect($rejectedEvent, $device);

                $this->checkUnknownCardThresholdAlert($schoolId, $now);

                return [
                    'client_event_id' => $rejectedEvent->client_event_id,
                    'status' => 'rejected',
                    'reject_reason' => 'card_unassigned',
                    'person' => null,
                ];
            }

            // As-of status evaluation (CRD-R8): evaluate card status at the event's scanned_at timestamp
            $statusAtScan = $this->evaluateStatusAt($identifier, $scannedAt);

            $isCurrentlyBlockedOrSuspended = in_array($identifier->status, [
                IdentifierStatus::Blocked->value,
                IdentifierStatus::Suspended->value,
            ], true);

            // Scans accepted offline before a block/suspension took effect are kept,
            // but flagged used_after_block_sync if a block/suspension predates the sync
            if ($isCurrentlyBlockedOrSuspended) {
                $isUsedAfterBlockSync = true;
            }

            if ($statusAtScan !== IdentifierStatus::Active->value) {
                $rejectReason = match ($statusAtScan) {
                    IdentifierStatus::Suspended->value => 'card_suspended',
                    IdentifierStatus::Blocked->value => 'card_blocked',
                    IdentifierStatus::Unassigned->value => 'card_unassigned',
                    default => 'card_inactive', // replaced or retired
                };

                $rejectedEvent = AttendanceEvent::create([
                    'school_id' => $schoolId,
                    'device_id' => $device->id,
                    'person_id' => $identifier->person_id,
                    'identifier_id' => $identifier->id,
                    'client_event_id' => $clientEventId,
                    'credential_hash' => $credHash,
                    'scanned_at' => $scannedAt,
                    'received_at' => $now,
                    'device_drift_seconds' => $driftSeconds,
                    'status' => 'rejected',
                    'reject_reason' => $rejectReason,
                    'source' => $payload['source'] ?? 'kiosk',
                    'raw_payload' => array_merge(
                        ['drift_anomaly' => $isDriftAnomaly],
                        $isUsedAfterBlockSync ? ['used_after_block_sync' => true] : []
                    ),
                ]);

                $this->getAnomalyService()->inspect($rejectedEvent, $device, $identifier->person);

                return [
                    'client_event_id' => $rejectedEvent->client_event_id,
                    'status' => 'rejected',
                    'reject_reason' => $rejectReason,
                    'used_after_block_sync' => $isUsedAfterBlockSync,
                    'person' => [
                        'id' => $identifier->person->id,
                        'name' => $identifier->person->name,
                    ],
                ];
            }

            $person = $identifier->person;
        }

        // 5. Schedule Resolution
        $schedule = $this->scheduleResolver->resolve($person, $scannedAt);
        if (! $schedule) {
            $rejectedEvent = AttendanceEvent::create([
                'school_id' => $schoolId,
                'device_id' => $device->id,
                'person_id' => $person->id,
                'identifier_id' => $identifier->id,
                'client_event_id' => $clientEventId,
                'credential_hash' => $credHash,
                'scanned_at' => $scannedAt,
                'received_at' => $now,
                'device_drift_seconds' => $driftSeconds,
                'status' => 'rejected',
                'reject_reason' => 'outside_schedule',
                'source' => $payload['source'] ?? 'kiosk',
            ]);

            return [
                'client_event_id' => $rejectedEvent->client_event_id,
                'status' => 'rejected',
                'reject_reason' => 'outside_schedule',
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                ],
            ];
        }

        // 6. Attendance Rule Evaluation
        $currentDay = AttendanceDay::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('person_id', $person->id)
            ->whereDate('date', $scannedAt->toDateString())
            ->first();

        $evaluation = $this->ruleEngine->evaluate($person, $scannedAt, $schedule, $currentDay);

        if ($evaluation->type === 'duplicate') {
            $duplicateEvent = AttendanceEvent::create([
                'school_id' => $schoolId,
                'device_id' => $device->id,
                'person_id' => $person->id,
                'identifier_id' => $identifier?->id,
                'client_event_id' => $clientEventId,
                'credential_hash' => $credHash,
                'scanned_at' => $scannedAt,
                'received_at' => $now,
                'device_drift_seconds' => $driftSeconds,
                'status' => 'duplicate',
                'reject_reason' => 'debounced',
                'source' => $payload['source'] ?? 'kiosk',
            ]);

            $this->getAnomalyService()->inspect($duplicateEvent, $device, $person);

            return [
                'client_event_id' => $clientEventId,
                'status' => 'duplicate',
                'reject_reason' => 'debounced',
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                ],
            ];
        }

        // 7. Transactional Storage & Day Projection
        return DB::transaction(function () use (
            $schoolId,
            $device,
            $person,
            $identifier,
            $clientEventId,
            $credHash,
            $scannedAt,
            $now,
            $driftSeconds,
            $isDriftAnomaly,
            $isUsedAfterBlockSync,
            $payload,
            $evaluation
        ) {
            $event = AttendanceEvent::create([
                'school_id' => $schoolId,
                'device_id' => $device->id,
                'person_id' => $person->id,
                'identifier_id' => $identifier?->id,
                'client_event_id' => $clientEventId,
                'credential_hash' => $credHash,
                'scanned_at' => $scannedAt,
                'received_at' => $now,
                'device_drift_seconds' => $driftSeconds,
                'status' => 'accepted',
                'source' => $payload['source'] ?? 'kiosk',
                'raw_payload' => array_merge([
                    'drift_anomaly' => $isDriftAnomaly,
                    'late_minutes' => $evaluation->lateMinutes,
                    'early_departure_minutes' => $evaluation->earlyDepartureMinutes,
                    'operator_notes' => $payload['operator_notes'] ?? null,
                ], $isUsedAfterBlockSync ? [
                    'used_after_block_sync' => true,
                ] : [], ! empty($payload['is_manual']) ? [
                    'manual_by_operator' => true,
                ] : []),
            ]);

            $this->dayProjector->projectEvent($event, $person, $evaluation);

            $this->getAnomalyService()->inspect($event, $device, $person);

            event(AttendanceRecorded::fromIngest($event, $person, $evaluation));

            return [
                'client_event_id' => $event->client_event_id,
                'status' => 'accepted',
                'type' => $evaluation->type,
                'day_status' => $evaluation->dayStatus,
                'late_minutes' => $evaluation->lateMinutes,
                'early_departure_minutes' => $evaluation->earlyDepartureMinutes,
                'clock_drift_seconds' => $driftSeconds,
                'used_after_block_sync' => $isUsedAfterBlockSync,
                'person' => [
                    'id' => $person->id,
                    'name' => $person->name,
                    'type' => $person->type,
                ],
            ];
        });
    }

    /**
     * Evaluate the identifier's status at a specific point in time using status history (CRD-R8).
     */
    protected function evaluateStatusAt(Identifier $identifier, CarbonImmutable $scannedAt): string
    {
        $historyAtScan = IdentifierStatusHistory::withoutSchoolScope()
            ->where('identifier_id', $identifier->id)
            ->where('created_at', '<=', $scannedAt)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($historyAtScan) {
            return $historyAtScan->to_status;
        }

        // If no transition exists at or before scanned_at, check if transitions exist after scanned_at
        $earliestHistory = IdentifierStatusHistory::withoutSchoolScope()
            ->where('identifier_id', $identifier->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        if ($earliestHistory && ! empty($earliestHistory->from_status)) {
            return $earliestHistory->from_status;
        }

        // Fallback: check status_changed_at if set
        if ($identifier->status_changed_at && $scannedAt->lt($identifier->status_changed_at)) {
            if (in_array($identifier->status, [
                IdentifierStatus::Blocked->value,
                IdentifierStatus::Suspended->value,
            ], true)) {
                return IdentifierStatus::Active->value;
            }
        }

        // Fallback to the current status
        return $identifier->status;
    }

    protected function checkUnknownCardThresholdAlert(int $schoolId, CarbonImmutable $now): void
    {
        $school = School::find($schoolId);
        if (! $school) {
            return;
        }

        $threshold = (int) ($school->settings['unknown_card_alert_threshold'] ?? 5);
        if ($threshold <= 0) {
            return;
        }

        $todayCount = AttendanceEvent::where('school_id', $schoolId)
            ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
            ->whereDate('scanned_at', $now->toDateString())
            ->count();

        if ($todayCount >= $threshold && ($todayCount % $threshold === 0)) {
            $admins = User::where(function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId)->orWhereNull('school_id');
            })
                ->where(function ($q) {
                    $q->whereHas('roles', function ($rq) {
                        $rq->whereIn('name', [RoleEnum::Staff->value, RoleEnum::SchoolAdmin->value, RoleEnum::SuperAdmin->value]);
                    });
                })
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::make()
                    ->title(__('card.notifications.unknown_card_threshold_title', ['count' => $todayCount], $school->locale ?? 'id'))
                    ->body(__('card.notifications.unknown_card_threshold_body', ['count' => $todayCount], $school->locale ?? 'id'))
                    ->warning()
                    ->actions([
                        Action::make('view_queue')
                            ->label(__('card.notifications.view_unassigned_queue', [], $school->locale ?? 'id'))
                            ->url('/admin/unassigned-cards-queue'),
                    ])
                    ->sendToDatabase($admins);
            }
        }
    }
}
