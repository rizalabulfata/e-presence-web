<?php

namespace App\Domain\Roster\Models;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Attendance\Models\LeaveRequest;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $user_id
 * @property int|null $class_group_id
 * @property string $type
 * @property string $identifier_number
 * @property string $name
 * @property string $gender
 * @property string|null $email
 * @property string|null $phone
 * @property string $status
 * @property string|null $photo_path
 * @property-read ClassGroup|null $classGroup
 * @property-read User|null $user
 * @property-read Collection<int, Guardian> $guardians
 * @property-read Collection<int, Identifier> $identifiers
 */
class Person extends TenantModel
{
    use SoftDeletes;

    protected $table = 'persons';

    /**
     * @return BelongsTo<ClassGroup, $this>
     */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Guardian, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_person')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Identifier, $this>
     */
    public function identifiers(): HasMany
    {
        return $this->hasMany(Identifier::class);
    }

    /**
     * @return HasMany<Identifier, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Identifier::class)->where('type', 'rfid_card');
    }

    /**
     * @return HasOne<Identifier, $this>
     */
    public function activeCard(): HasOne
    {
        return $this->hasOne(Identifier::class)
            ->where('type', 'rfid_card')
            ->where('status', 'active');
    }

    /**
     * @return HasMany<AttendanceDay, $this>
     */
    public function attendanceDays(): HasMany
    {
        return $this->hasMany(AttendanceDay::class);
    }

    /**
     * @return HasMany<AttendanceEvent, $this>
     */
    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    /**
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeStudents(Builder $query): Builder
    {
        return $query->where('type', 'student');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('type', ['teacher', 'staff']);
    }

    /**
     * Get preferred nickname with fallback to first name (LNG-24).
     */
    public function getShortNameAttribute(): string
    {
        if (filled($this->nickname)) {
            return $this->nickname;
        }

        $parts = explode(' ', trim($this->name));

        return $parts[0] ?? $this->name;
    }
}
