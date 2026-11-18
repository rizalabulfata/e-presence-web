<?php

namespace App\Models;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Tenancy\Models\School;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Support\Config;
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
    use HasApiTokens, HasFactory, HasRoles, Notifiable, PreventsDeletionWithRelations, SoftDeletes;

    /**
     * The guard name for Spatie permissions and roles (pinned for both web and Sanctum).
     */
    protected string $guard_name = 'web';

    public function preventDeleteRelations(): array
    {
        return [
            'person' => 'profil person terkait',
            'guardian' => 'wali murid terkait',
        ];
    }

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

    /**
     * A model may have multiple roles.
     * Override Spatie roles() relation to support multi-tenant user listings
     * and administration regardless of global getPermissionsTeamId().
     */
    public function roles(): BelongsToMany
    {
        $relation = $this->morphToMany(
            Config::roleModel(),
            'model',
            Config::modelHasRolesTable(),
            Config::morphKey(),
            app(PermissionRegistrar::class)->pivotRole
        );

        if (! Config::teamsEnabled()) {
            return $relation;
        }

        $teamsKey = Config::teamForeignKey();
        $relation->withPivot($teamsKey);
        $teamField = Config::rolesTable().'.'.$teamsKey;
        $pivotTable = Config::modelHasRolesTable();
        $pivotColumn = $pivotTable.'.'.$teamsKey;

        $currentTeamId = getPermissionsTeamId();

        // If this model instance exists and has school_id:
        if ($this->exists && $this->school_id !== null) {
            $teamId = $currentTeamId ?? $this->school_id;

            return $relation->wherePivot($teamsKey, $teamId)
                ->where(fn ($q) => $q->whereNull($teamField)->orWhere($teamField, $teamId));
        }

        // If this model instance exists and is a global user (like super_admin or foundation) without a school_id:
        if ($this->exists && ($this->school_id === null || in_array($this->role, [RoleEnum::SuperAdmin->value, RoleEnum::Foundation->value], true))) {
            return $relation->wherePivotNull($teamsKey);
        }

        // When eager-loading on query builder (where $this->exists is false):
        // Allow loading both global roles (pivot school_id is null) and current team roles!
        if ($currentTeamId !== null) {
            return $relation->where(function ($q) use ($pivotColumn, $teamField, $currentTeamId) {
                $q->where(function ($sub) use ($pivotColumn, $teamField, $currentTeamId) {
                    $sub->where($pivotColumn, $currentTeamId)
                        ->where(fn ($r) => $r->whereNull($teamField)->orWhere($teamField, $currentTeamId));
                })->orWhereNull($pivotColumn);
            });
        }

        // If in global/super_admin context with no current team id, allow all pivots:
        return $relation;
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role === RoleEnum::SuperAdmin->value) {
            return true;
        }

        if (! method_exists($this, 'roles')) {
            return false;
        }

        // Check if user has global super_admin role without corrupting the in-memory roles relation
        return $this->roles()
            ->where('name', RoleEnum::SuperAdmin->value)
            ->whereNull('model_has_roles.school_id')
            ->exists();
    }

    public function isFoundation(): bool
    {
        return $this->role === RoleEnum::Foundation->value
            || $this->hasRole(RoleEnum::Foundation->value);
    }

    public function isSchoolAdmin(): bool
    {
        return in_array($this->role, [RoleEnum::SuperAdmin->value, RoleEnum::Foundation->value, RoleEnum::SchoolAdmin->value], true)
            || $this->hasAnyRole([RoleEnum::SuperAdmin->value, RoleEnum::Foundation->value, RoleEnum::SchoolAdmin->value]);
    }

    public function isTeacher(): bool
    {
        return in_array($this->role, [RoleEnum::HomeroomTeacher->value, 'teacher'], true)
            || $this->hasRole(RoleEnum::HomeroomTeacher->value);
    }

    public function isOperator(): bool
    {
        return in_array($this->role, [RoleEnum::Staff->value, 'operator'], true)
            || $this->hasAnyRole([RoleEnum::Staff->value, 'operator']);
    }

    public function isStaff(): bool
    {
        return $this->isOperator();
    }

    public function isGuardian(): bool
    {
        return $this->role === RoleEnum::Guardian->value
            || $this->hasRole(RoleEnum::Guardian->value);
    }

    /**
     * Get the highest (minimum numerical order) role order for this user.
     * Order 1 is highest (e.g. super_admin), Order 2 is foundation, Order 3 is school_admin, etc.
     */
    public function getHighestRoleOrder(): int
    {
        if ($this->isSuperAdmin()) {
            return RoleEnum::SuperAdmin->order();
        }

        $orders = [];

        // 1. Check assigned Spatie roles
        if (method_exists($this, 'roles')) {
            $roleOrders = $this->roles()->whereNotNull('order')->pluck('order')->all();
            if (! empty($roleOrders)) {
                $orders = array_merge($orders, $roleOrders);
            }
        }

        // 2. Also check role string column on users table if present
        if (! empty($this->role)) {
            $roleRecord = Role::where('name', $this->role)->first();
            if ($roleRecord && $roleRecord->order !== null) {
                $orders[] = (int) $roleRecord->order;
            } elseif ($enum = RoleEnum::tryFrom($this->role)) {
                $orders[] = $enum->order();
            }
        }

        return ! empty($orders) ? min($orders) : 100;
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
            if ($this->isSuperAdmin() || $this->isFoundation()) {
                return true;
            }

            if (in_array($this->role, RoleEnum::panelEligibleRoles(), true)) {
                return true;
            }

            return $this->hasAnyRole(RoleEnum::panelEligibleRoles());
        }

        return false;
    }
}
