<?php

namespace App\Models;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int|null $school_id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $phone
 * @property bool $is_active
 * @property string $locale
 * @property Carbon|null $last_login_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read School|null $school
 * @property-read Person|null $person
 * @property-read Guardian|null $guardian
 */
#[Fillable(['school_id', 'name', 'email', 'password', 'role', 'phone', 'locale', 'address_preference', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The guard name for Spatie permissions and roles (pinned for both web and Sanctum).
     */
    protected string $guard_name = 'web';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        if (! method_exists($this, 'roles')) {
            return false;
        }

        // Check if user has global super_admin role without corrupting the in-memory roles relation
        return $this->roles()
            ->where('name', 'super_admin')
            ->whereNull('model_has_roles.school_id')
            ->exists();
    }

    public function isSchoolAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'school_admin'], true);
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isGuardian(): bool
    {
        return $this->role === 'guardian';
    }

    public function suspend(): void
    {
        $oldStatus = $this->is_active;
        $this->is_active = false;
        $this->save();

        // Revoke all Sanctum personal access tokens immediately (ACC-10)
        $this->tokens()->delete();

        // Invalidate active web sessions immediately
        DB::table('sessions')->where('user_id', $this->id)->delete();

        app(AuditLogger::class)->logUserStatusChange($this, $oldStatus, false);
    }

    public function reactivate(): void
    {
        $oldStatus = $this->is_active;
        $this->is_active = true;
        $this->save();

        app(AuditLogger::class)->logUserStatusChange($this, $oldStatus, true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            if ($this->isSuperAdmin()) {
                return true;
            }

            if (in_array($this->role, ['school_admin', 'teacher', 'staff', 'homeroom_teacher'], true)) {
                return true;
            }

            $panelEligibleRoles = [
                'super_admin',
                'school_admin',
                'homeroom_teacher',
                'staff',
                'attendance_admin',
                'subject_teacher',
            ];

            return $this->hasAnyRole($panelEligibleRoles);
        }

        return false;
    }
}
