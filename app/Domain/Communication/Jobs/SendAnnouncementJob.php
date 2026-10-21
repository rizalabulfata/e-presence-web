<?php

namespace App\Domain\Communication\Jobs;

use App\Domain\Communication\Models\Announcement;
use App\Domain\Notification\Contracts\PushNotificationService;
use App\Domain\Notification\Models\PushToken;
use App\Domain\Roster\Models\Guardian;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAnnouncementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $announcementId
    ) {}

    public function handle(PushNotificationService $pushService): void
    {
        $announcement = Announcement::withoutGlobalScopes()->find($this->announcementId);
        if (! $announcement || $announcement->status === 'cancelled') {
            return;
        }

        $announcement->update(['status' => 'sending']);

        // Resolve target guardians
        $query = Guardian::withoutGlobalScopes()->where('guardians.school_id', $announcement->school_id);

        if ($announcement->target_type === 'grade' && $announcement->target_id) {
            $query->whereHas('students', function ($q) use ($announcement) {
                $q->whereHas('classGroup', function ($cq) use ($announcement) {
                    $cq->where('grade_id', $announcement->target_id);
                });
            });
        } elseif ($announcement->target_type === 'class' && $announcement->target_id) {
            $query->whereHas('students', function ($q) use ($announcement) {
                $q->where('class_group_id', $announcement->target_id);
            });
        }

        $guardians = $query->with('user')->get();
        $guardianIds = $guardians->pluck('id')->toArray();
        $userIds = $guardians->pluck('user_id')->filter()->toArray();

        // Get push tokens
        $tokens = PushToken::withoutGlobalScopes()
            ->where('school_id', $announcement->school_id)
            ->where('is_active', true)
            ->where(function ($q) use ($guardianIds, $userIds) {
                $q->where(function ($gq) use ($guardianIds) {
                    $gq->where('tokenable_type', Guardian::class)
                        ->whereIn('tokenable_id', $guardianIds);
                })->orWhere(function ($uq) use ($userIds) {
                    $uq->where('tokenable_type', User::class)
                        ->whereIn('tokenable_id', $userIds);
                });
            })
            ->get();

        $sentCount = 0;
        $failedCount = 0;

        foreach ($tokens->chunk(500) as $chunk) {
            foreach ($chunk as $token) {
                $success = $pushService->send(
                    token: $token,
                    title: $announcement->title,
                    body: mb_strimwidth($announcement->content, 0, 100, '...'),
                    data: [
                        'type' => 'announcement',
                        'announcement_id' => (string) $announcement->id,
                        'school_id' => (string) $announcement->school_id,
                    ]
                );

                if ($success) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }
            }
        }

        $announcement->update([
            'status' => 'sent',
            'published_at' => CarbonImmutable::now(),
            'total_recipients' => count($guardianIds),
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
        ]);
    }
}
