<?php

namespace App\Domain\Roster\Models;

use App\Domain\Notification\Models\PushToken;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'persons' => 'siswa terkait',
        ];
    }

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

    /**
     * Get preferred guardian address title (Ayah, Bunda, Bapak, Ibu, etc.) (LNG-23).
     */
    public function getPreferredAddressAttribute(): string
    {
        if (filled($this->address_preference)) {
            return $this->address_preference;
        }

        if (filled($this->user?->address_preference)) {
            return $this->user->address_preference;
        }

        return match ($this->relationship) {
            'mother' => 'Bunda',
            'father' => 'Ayah',
            default => 'Ayah/Bunda',
        };
    }
}
