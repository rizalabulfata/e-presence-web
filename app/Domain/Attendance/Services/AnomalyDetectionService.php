<?php

namespace App\Domain\Attendance\Services;

use App\Domain\Attendance\Models\Anomaly;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Device\Models\Device;
use App\Domain\Roster\Models\Person;

class AnomalyDetectionService
{
    /**
     * Inspect an ingested event and log anomalies if rules trigger.
     */
    public function inspect(AttendanceEvent $event, Device $device, ?Person $person = null): ?Anomaly
    {
        $school = $device->school;
        $settings = $school?->settings ?? [];
        $driftThreshold = (int) ($settings['clock_drift_threshold_seconds'] ?? 120);

        // 1. Clock drift check
        if (abs($event->device_drift_seconds) > $driftThreshold) {
            return Anomaly::create([
                'school_id' => $event->school_id,
                'attendance_event_id' => $event->id,
                'person_id' => $person?->id,
                'device_id' => $device->id,
                'type' => 'clock_drift',
                'severity' => abs($event->device_drift_seconds) >= 600 ? 'high' : 'medium',
                'details' => [
                    'drift_seconds' => $event->device_drift_seconds,
                    'threshold_seconds' => $driftThreshold,
                    'device_name' => $device->name,
                ],
                'status' => 'pending',
            ]);
        }

        // 2. Impossible Travel (different device within 60 seconds for same person)
        if ($person) {
            $recentScanOtherDevice = AttendanceEvent::withoutSchoolScope()
                ->where('school_id', $event->school_id)
                ->where('person_id', $person->id)
                ->where('id', '!=', $event->id)
                ->where('device_id', '!=', $device->id)
                ->get()
                ->first(function (AttendanceEvent $other) use ($event): bool {
                    return abs($event->scanned_at->diffInSeconds($other->scanned_at)) <= 60;
                });

            if ($recentScanOtherDevice) {
                return Anomaly::create([
                    'school_id' => $event->school_id,
                    'attendance_event_id' => $event->id,
                    'person_id' => $person->id,
                    'device_id' => $device->id,
                    'type' => 'impossible_travel',
                    'severity' => 'high',
                    'details' => [
                        'current_device_id' => $device->id,
                        'current_device_name' => $device->name,
                        'conflicting_device_id' => $recentScanOtherDevice->device_id,
                        'conflicting_device_name' => $recentScanOtherDevice->device?->name,
                        'seconds_difference' => abs($event->scanned_at->diffInSeconds($recentScanOtherDevice->scanned_at)),
                    ],
                    'status' => 'pending',
                ]);
            }
        }

        // 3. Unknown Credential check
        if ($event->status === 'rejected' && $event->reject_reason === 'unrecognized_credential') {
            return Anomaly::create([
                'school_id' => $event->school_id,
                'attendance_event_id' => $event->id,
                'person_id' => null,
                'device_id' => $device->id,
                'type' => 'unknown_credential',
                'severity' => 'low',
                'details' => [
                    'credential_hash' => $event->credential_hash,
                    'device_name' => $device->name,
                    'scanned_at' => $event->scanned_at->toIso8601String(),
                ],
                'status' => 'pending',
            ]);
        }

        return null;
    }
}
