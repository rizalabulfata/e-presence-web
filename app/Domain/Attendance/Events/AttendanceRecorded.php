<?php

namespace App\Domain\Attendance\Events;

use App\Domain\Attendance\DTOs\AttendanceEvaluationResult;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Roster\Models\Person;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceRecorded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int>  $guardianIds
     */
    public function __construct(
        public int $schoolId,
        public int $eventId,
        public string $clientEventId,
        public int $personId,
        public string $personName,
        public string $personType,
        public ?int $classGroupId,
        public array $guardianIds,
        public string $attendanceType,
        public string $dayStatus,
        public int $lateMinutes,
        public string $scannedAt,
        public ?string $deviceUuid = null,
    ) {}

    /**
     * Named factory from models and evaluation DTO.
     */
    public static function fromIngest(
        AttendanceEvent $event,
        Person $person,
        AttendanceEvaluationResult $evaluation
    ): self {
        $guardianIds = $person->guardians()->pluck('guardians.id')->toArray();

        return new self(
            schoolId: $event->school_id,
            eventId: $event->id,
            clientEventId: $event->client_event_id,
            personId: $person->id,
            personName: $person->name,
            personType: $person->type,
            classGroupId: $person->class_group_id,
            guardianIds: $guardianIds,
            attendanceType: $evaluation->type,
            dayStatus: $evaluation->dayStatus,
            lateMinutes: $evaluation->lateMinutes,
            scannedAt: $event->scanned_at->toIso8601String(),
            deviceUuid: $event->device?->device_uuid,
        );
    }

    /**
     * @return array<Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('school.'.$this->schoolId),
        ];

        if ($this->classGroupId) {
            $channels[] = new PrivateChannel('class.'.$this->classGroupId);
        }

        foreach ($this->guardianIds as $guardianId) {
            $channels[] = new PrivateChannel('guardian.'.$guardianId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'AttendanceRecorded';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'event_id' => $this->eventId,
            'client_event_id' => $this->clientEventId,
            'person_id' => $this->personId,
            'person_name' => $this->personName,
            'person_type' => $this->personType,
            'class_group_id' => $this->classGroupId,
            'attendance_type' => $this->attendanceType,
            'day_status' => $this->dayStatus,
            'late_minutes' => $this->lateMinutes,
            'scanned_at' => $this->scannedAt,
            'device_uuid' => $this->deviceUuid,
        ];
    }
}
