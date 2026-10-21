<?php

namespace App\Domain\Roster\Models;

use App\Domain\Notification\Models\PushToken;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $user_id
 * @property string $name
 * @property string $relationship
 * @property string $phone
 * @property string|null $email
 * @property string|null $address
 * @property-read User|null $user
 * @property-read Collection<int, Person> $persons
 */
class Guardian extends TenantModel
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'guardian_person')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * @return MorphMany<PushToken, $this>
     */
    public function pushTokens(): MorphMany
    {
        return $this->morphMany(PushToken::class, 'tokenable');
    }
}
