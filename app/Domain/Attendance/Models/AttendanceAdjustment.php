<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $attendance_day_id
 * @property int $adjusted_by_user_id
 * @property string $previous_status
 * @property string $new_status
 * @property string $reason
 * @property CarbonImmutable $created_at
 * @property-read AttendanceDay $attendanceDay
 * @property-read User $adjustedByUser
 */
class AttendanceAdjustment extends TenantModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AttendanceDay, $this>
     */
    public function attendanceDay(): BelongsTo
    {
        return $this->belongsTo(AttendanceDay::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by_user_id');
    }
}
