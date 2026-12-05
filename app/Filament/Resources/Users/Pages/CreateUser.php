<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    use HasBackNavigation;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $roles = $data['roles'] ?? [];
        $isSuperAdminRole = in_array(RoleEnum::SuperAdmin->value, (array) $roles, true);

        if (! $isSuperAdminRole && ! empty($roles)) {
            $isSuperAdminRole = Role::whereIn('id', (array) $roles)
                ->where('name', RoleEnum::SuperAdmin->value)
                ->exists();
        }

        $schoolId = app(CurrentSchool::class)->get();
        if ($schoolId !== null && ! $isSuperAdminRole) {
            $data['school_id'] = $schoolId;
        }

        if (isset($data['roles']) && auth()->check()) {
            $guard = app(PrivilegeEscalationGuard::class);
            $guard->ensureCannotAssignSuperAdmin(auth()->user(), (array) $data['roles']);
            $guard->ensureCannotAssignHigherRole(auth()->user(), (array) $data['roles']);

            $primaryRole = Role::whereIn('id', (array) $data['roles'])
                ->orWhereIn('name', (array) $data['roles'])
                ->orderBy('order', 'asc')
                ->first();
            if ($primaryRole) {
                $data['role'] = $primaryRole->name;
            }
        }

        return Arr::except($data, ['person_id']);
    }

    protected function afterCreate(): void
    {
        if ($this->record->isSuperAdmin() || in_array($this->record->role, [RoleEnum::SuperAdmin->value, RoleEnum::Foundation->value], true)) {
            DB::table('model_has_roles')
                ->where('model_type', $this->record->getMorphClass())
                ->where('model_id', $this->record->getKey())
                ->update(['school_id' => null]);
        } elseif ($this->record->school_id !== null) {
            DB::table('model_has_roles')
                ->where('model_type', $this->record->getMorphClass())
                ->where('model_id', $this->record->getKey())
                ->whereNull('school_id')
                ->update(['school_id' => $this->record->school_id]);
        }

        $personId = $this->data['person_id'] ?? null;
        if ($personId) {
            Person::where('id', $personId)->update(['user_id' => $this->record->id]);
        }
    }
}
