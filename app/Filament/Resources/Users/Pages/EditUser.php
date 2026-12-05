<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    use HasBackNavigation;

    protected static string $resource = UserResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $actor = auth()->user();
        if ($actor && ! $actor->isSuperAdmin() && $this->record->getHighestRoleOrder() < $actor->getHighestRoleOrder()) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengubah pengguna dengan peran lebih tinggi dari Anda.');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            DeleteAction::make()
                ->hidden(fn (): bool => ! auth()->user()?->isSuperAdmin() && $this->record->getHighestRoleOrder() < auth()->user()?->getHighestRoleOrder()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $person = Person::where('user_id', $this->record->id)->first();
        if ($person) {
            $data['person_id'] = $person->id;
        }

        if (empty($data['roles'])) {
            $roleIds = $this->record->roles->pluck('id')->all();
            if (empty($roleIds) && ! empty($this->record->role)) {
                $roleModel = Role::where('name', $this->record->role)->first();
                if ($roleModel) {
                    $roleIds = [$roleModel->id];
                }
            }
            $data['roles'] = $roleIds;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $guard = app(PrivilegeEscalationGuard::class);
        $schoolId = $this->record->school_id ?? app(CurrentSchool::class)->get() ?? 0;

        if (isset($data['roles']) && auth()->check()) {
            $guard->ensureCannotAssignSuperAdmin(auth()->user(), (array) $data['roles']);
            $guard->ensureCannotAssignHigherRole(auth()->user(), (array) $data['roles']);
            $guard->ensureCannotRemoveOwnLastAdminRole(auth()->user(), $this->record, (array) $data['roles']);
            $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($this->record, (int) $schoolId, isSuspending: false, newRoles: (array) $data['roles']);

            $primaryRole = Role::whereIn('id', (array) $data['roles'])
                ->orWhereIn('name', (array) $data['roles'])
                ->orderBy('order', 'asc')
                ->first();
            if ($primaryRole) {
                $data['role'] = $primaryRole->name;
            }
        }

        if (isset($data['is_active']) && ! $data['is_active']) {
            $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($this->record, (int) $schoolId, isSuspending: true);
        }

        return Arr::except($data, ['person_id']);
    }

    protected function afterSave(): void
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
            // Detach previous person if different
            Person::where('user_id', $this->record->id)
                ->where('id', '!=', $personId)
                ->update(['user_id' => null]);

            Person::where('id', $personId)->update(['user_id' => $this->record->id]);
        } else {
            Person::where('user_id', $this->record->id)->update(['user_id' => null]);
        }
    }
}
