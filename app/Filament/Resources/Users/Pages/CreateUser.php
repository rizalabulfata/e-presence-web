<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $schoolId = app(CurrentSchool::class)->get();
        if ($schoolId !== null) {
            $data['school_id'] = $schoolId;
        }

        if (isset($data['roles'])) {
            $guard = app(PrivilegeEscalationGuard::class);
            $guard->ensureCannotAssignSuperAdmin(auth()->user(), (array) $data['roles']);
        }

        return Arr::except($data, ['person_id']);
    }

    protected function afterCreate(): void
    {
        $personId = $this->data['person_id'] ?? null;
        if ($personId) {
            Person::where('id', $personId)->update(['user_id' => $this->record->id]);
        }
    }
}
