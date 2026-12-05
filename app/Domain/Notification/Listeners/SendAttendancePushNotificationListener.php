<?php

namespace App\Domain\Notification\Listeners;

use App\Domain\Attendance\Events\AttendanceRecorded;
use App\Domain\Notification\Jobs\SendPushNotificationJob;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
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

        $school = School::find($event->schoolId);
        $settings = $school?->settings ?? [];
        $emojisEnabled = (bool) ($settings['arrival_emojis_enabled'] ?? true);
        $tone = $settings['tone'] ?? 'santai'; // 'santai' | 'resmi'

        $timeFormatted = Carbon::parse($event->scannedAt)->format('H:i');
        $childName = $person->short_name; // nickname with fallback to first name (LNG-24)

        foreach ($guardians as $guardian) {
            $isPrimary = (bool) ($guardian->pivot->is_primary ?? true);
            $address = $guardian->preferred_address; // Ayah/Bunda/Bapak/Ibu (LNG-23)

            foreach ($guardian->pushTokens as $pushToken) {
                if (! $pushToken->is_active) {
                    continue;
                }

                $locale = $pushToken->locale ?? 'id';
                [$title, $body] = $this->formatMessage(
                    $event,
                    $childName,
                    $address,
                    $timeFormatted,
                    $locale,
                    $emojisEnabled,
                    $tone
                );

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
     * Format friendly push notification message according to PRD §5.6-§5.7 (LNG-23,24,25,28 / F3-28, F5-01,02,06,07).
     *
     * @return array{0: string, 1: string}
     */
    protected function formatMessage(
        AttendanceRecorded $event,
        string $studentName,
        string $address,
        string $time,
        string $locale,
        bool $emojisEnabled = true,
        string $tone = 'santai'
    ): array {
        $isIndonesian = $locale === 'id';

        if (! $isIndonesian) {
            if (in_array($event->attendanceType, ['out', 'check_out'], true)) {
                return [
                    'School Departure',
                    "{$studentName} left school at {$time}.",
                ];
            }

            if ($event->dayStatus === 'late') {
                return [
                    'Late Arrival Notice',
                    "{$studentName} arrived at {$time}, {$event->lateMinutes} mins after start time.",
                ];
            }

            return [
                'School Arrival',
                "{$studentName} arrived at school at {$time}.",
            ];
        }

        // Indonesian Localization with Tone Toggle (LNG-28) & Emoji Setting (§5.6)
        if (in_array($event->attendanceType, ['out', 'check_out'], true)) {
            $body = $tone === 'resmi'
                ? "{$studentName} telah melakukan absensi pulang pukul {$time}."
                : "{$studentName} sudah pulang dari sekolah pukul {$time}.";

            return ['Presensi Pulang', $body];
        }

        if ($event->dayStatus === 'late') {
            $body = $tone === 'resmi'
                ? "{$studentName} tercatat terlambat pada pukul {$time} ({$event->lateMinutes} menit)."
                : "{$studentName} datang pukul {$time}, sedikit lewat dari jam masuk ({$event->lateMinutes} menit).";

            return ['Presensi Masuk (Terlambat)', $body];
        }

        $emoji = $emojisEnabled ? '✨ ' : '';
        $body = $tone === 'resmi'
            ? "{$studentName} telah melakukan absensi masuk pukul {$time}."
            : "{$emoji}{$studentName} sudah sampai di sekolah pukul {$time}.";

        return ['Presensi Masuk', $body];
    }
}
