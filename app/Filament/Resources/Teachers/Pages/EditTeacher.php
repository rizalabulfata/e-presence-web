<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Teachers\TeacherResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EditTeacher extends EditRecord
{
    use HasBackNavigation;

    protected static string $resource = TeacherResource::class;

    /**
     * @var array<string, mixed>
     */
    protected array $userData = [];

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! empty($data['user_id'])) {
            $data['create_user_account'] = true;
            $user = User::find($data['user_id']);
            if ($user) {
                $data['user_role'] = $user->role;
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->userData = [
            'create_user_account' => $data['create_user_account'] ?? false,
            'user_id' => $data['user_id'] ?? null,
            'user_password' => $data['user_password'] ?? null,
            'user_role' => $data['user_role'] ?? ($data['type'] === 'teacher' ? RoleEnum::HomeroomTeacher->value : RoleEnum::Staff->value),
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
            $role = $userData['user_role'] ?? ($person->type === 'teacher' ? RoleEnum::HomeroomTeacher->value : RoleEnum::Staff->value);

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

            if ($schoolId !== null) {
                DB::table('model_has_roles')
                    ->where('model_type', $user->getMorphClass())
                    ->where('model_id', $user->id)
                    ->whereNull('school_id')
                    ->update(['school_id' => $schoolId]);
            }

            $person->updateQuietly(['user_id' => $user->id]);
        } elseif ($person->user_id && $user = $person->user) {
            $user->update([
                'name' => $person->name,
                'email' => $person->email ?: $user->email,
                'phone' => $person->phone,
                'is_active' => $person->status === 'active',
            ]);

            if (! empty($userData['user_role'])) {
                $newRole = $userData['user_role'];
                if ($user->role !== $newRole || ! $user->hasRole($newRole)) {
                    $user->update(['role' => $newRole]);
                    if ($schoolId !== null && function_exists('setPermissionsTeamId')) {
                        setPermissionsTeamId($schoolId);
                    }
                    $user->syncRoles([$newRole]);

                    if ($schoolId !== null) {
                        DB::table('model_has_roles')
                            ->where('model_type', $user->getMorphClass())
                            ->where('model_id', $user->id)
                            ->whereNull('school_id')
                            ->update(['school_id' => $schoolId]);
                    }
                }
            }
        }
    }
}
