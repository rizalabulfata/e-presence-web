<?php

namespace App\Domain\Notification\Listeners;

use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Notification\Jobs\SendPushNotificationJob;
use App\Domain\Roster\Models\Person;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;

class SendAttendancePushNotificationListener implements ShouldQueue
{
    public function handle(AttendanceRecorded $event): void
    {
        if ($event->personType !== 'student') {
            return;
        }

        $person = Person::find($event->personId);

        if (! $person) {
            return;
        }

        $guardians = $person->guardians()->with('pushTokens')->get();

        if ($guardians->isEmpty()) {
            return;
        }

        $timeFormatted = Carbon::parse($event->scannedAt)->format('H:i');

        foreach ($guardians as $guardian) {
            $isPrimary = (bool) ($guardian->pivot->is_primary ?? true);

            foreach ($guardian->pushTokens as $pushToken) {
                if (! $pushToken->is_active) {
                    continue;
                }

                $locale = $pushToken->locale ?? 'id';
                [$title, $body] = $this->formatMessage($event, $person->name, $timeFormatted, $locale);

                SendPushNotificationJob::dispatch(
                    $pushToken->id,
                    $title,
                    $body,
                    [
                        'event_id' => (string) $event->eventId,
                        'person_id' => (string) $person->id,
                        'attendance_type' => $event->attendanceType,
                        'day_status' => $event->dayStatus,
                        'scanned_at' => $event->scannedAt,
                    ],
                    $event->schoolId,
                );
            }
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function formatMessage(AttendanceRecorded $event, string $studentName, string $time, string $locale): array
    {
        $isIndonesian = $locale === 'id';

        if ($event->attendanceType === 'out') {
            return [
                $isIndonesian ? 'Presensi Pulang Sekolah' : 'School Departure',
                $isIndonesian
                    ? "{$studentName} telah menyelesaikan kegiatan sekolah dan pulang pada pukul {$time} WIB."
                    : "{$studentName} has departed from school at {$time}.",
            ];
        }

        if ($event->dayStatus === 'late') {
            return [
                $isIndonesian ? 'Presensi Masuk (Terlambat)' : 'Late Arrival Notice',
                $isIndonesian
                    ? "{$studentName} tiba di sekolah pukul {$time} WIB (Terlambat {$event->lateMinutes} menit)."
                    : "{$studentName} arrived at school at {$time} ({$event->lateMinutes} mins late).",
            ];
        }

        return [
            $isIndonesian ? 'Presensi Masuk Tepat Waktu' : 'On-Time Arrival',
            $isIndonesian
                ? "{$studentName} telah hadir di sekolah pada pukul {$time} WIB."
                : "{$studentName} has arrived at school at {$time}.",
        ];
    }
}
