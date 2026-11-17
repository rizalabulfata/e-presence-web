<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Teachers\TeacherResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EditTeacher extends EditRecord
{
    protected static string $resource = TeacherResource::class;

    /**
     * @var array<string, mixed>
     */
    protected array $userData = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! empty($data['user_id'])) {
            $data['create_user_account'] = true;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->userData = [
            'create_user_account' => $data['create_user_account'] ?? false,
            'user_id' => $data['user_id'] ?? null,
            'user_password' => $data['user_password'] ?? null,
            'user_role' => $data['user_role'] ?? ($data['type'] === 'teacher' ? 'homeroom_teacher' : 'staff'),
        ];

        return Arr::except($data, ['create_user_account', 'user_id', 'user_password', 'user_role']);
    }

    protected function afterSave(): void
    {
        $person = $this->record;
        $schoolId = $person->school_id ?? app(CurrentSchool::class)->get();
        $userData = $this->userData;

        $userId = $userData['user_id'] ?? null;
        $createAccount = (bool) ($userData['create_user_account'] ?? false);

        if ($userId) {
            $person->updateQuietly(['user_id' => $userId]);

            return;
        }

        if ($createAccount && empty($person->user_id)) {
            $email = $person->email;
            if (blank($email)) {
                $school = $person->school;
                $schoolSlug = $school?->code ? Str::lower($school->code) : 'school';
                $email = Str::slug($person->identifier_number)."@{$schoolSlug}.local";
                $person->updateQuietly(['email' => $email]);
            }

            $user = User::where('email', $email)->first();
            $role = $userData['user_role'] ?? ($person->type === 'teacher' ? 'homeroom_teacher' : 'staff');

            if (! $user) {
                $rawPassword = ! empty($userData['user_password']) ? $userData['user_password'] : 'password123';
                $user = User::create([
                    'name' => $person->name,
                    'email' => $email,
                    'phone' => $person->phone,
                    'password' => Hash::make($rawPassword),
                    'school_id' => $schoolId,
                    'role' => $role,
                    'locale' => 'id',
                    'is_active' => $person->status === 'active',
                ]);
            }

            if ($schoolId !== null && function_exists('setPermissionsTeamId')) {
                setPermissionsTeamId($schoolId);
            }

            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }

            $person->updateQuietly(['user_id' => $user->id]);
        } elseif ($person->user_id && $user = $person->user) {
            $user->update([
                'name' => $person->name,
                'email' => $person->email ?: $user->email,
                'phone' => $person->phone,
                'is_active' => $person->status === 'active',
            ]);
        }
    }
}
