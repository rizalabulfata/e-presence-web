<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Concerns\FillsFormWithFakeData;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Teachers\TeacherResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateTeacher extends CreateRecord
{
    use FillsFormWithFakeData;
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
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $schoolId = app(CurrentSchool::class)->get();
        if ($schoolId !== null) {
            $data['school_id'] = $schoolId;
        }

        $this->userData = [
            'create_user_account' => $data['create_user_account'] ?? true,
            'user_id' => $data['user_id'] ?? null,
            'user_password' => $data['user_password'] ?? 'password123',
            'user_role' => $data['user_role'] ?? ($data['type'] === 'teacher' ? RoleEnum::HomeroomTeacher->value : RoleEnum::Staff->value),
        ];

        return Arr::except($data, ['create_user_account', 'user_id', 'user_password', 'user_role']);
    }

    protected function afterCreate(): void
    {
        $person = $this->record;
        $schoolId = $person->school_id ?? app(CurrentSchool::class)->get();
        $userData = $this->userData;

        $userId = $userData['user_id'] ?? null;
        $createAccount = (bool) ($userData['create_user_account'] ?? true);

        if ($userId) {
            $person->updateQuietly(['user_id' => $userId]);

            return;
        }

        if ($createAccount) {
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
            } else {
                if ($user->school_id === null && $schoolId !== null) {
                    $user->update(['school_id' => $schoolId]);
                }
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
        }
    }
}
