<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Academic\Models\TimetableSession;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $school_id
 * @property int $timetable_session_id
 * @property int $person_id
 * @property Carbon $date
 * @property string $status
 * @property string $source
 * @property string|null $remarks
 * @property int|null $marked_by_user_id
 * @property int|null $substitute_teacher_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TimetableSession $session
 * @property-read Person $person
 * @property-read User|null $markedBy
 * @property-read Person|null $substituteTeacher
 */
class SessionAttendance extends TenantModel
{
    protected $table = 'session_attendances';

    protected $casts = [
        'date' => 'date',
    ];

    /**
     * @return BelongsTo<TimetableSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TimetableSession::class, 'timetable_session_id');
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by_user_id');
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'substitute_teacher_id');
    }
}
