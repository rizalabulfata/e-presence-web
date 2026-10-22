<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $person = Person::where('user_id', $this->record->id)->first();
        if ($person) {
            $data['person_id'] = $person->id;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $guard = app(PrivilegeEscalationGuard::class);
        $schoolId = $this->record->school_id ?? app(CurrentSchool::class)->get() ?? 0;

        if (isset($data['roles'])) {
            $guard->ensureCannotAssignSuperAdmin(auth()->user(), (array) $data['roles']);
            $guard->ensureCannotRemoveOwnLastAdminRole(auth()->user(), $this->record, (array) $data['roles']);
            $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($this->record, (int) $schoolId, isSuspending: false, newRoles: (array) $data['roles']);
        }

        if (isset($data['is_active']) && ! $data['is_active']) {
            $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($this->record, (int) $schoolId, isSuspending: true);
        }

        return Arr::except($data, ['person_id']);
    }

    protected function afterSave(): void
    {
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
