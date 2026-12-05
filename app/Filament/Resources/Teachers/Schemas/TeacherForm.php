<?php

namespace App\Filament\Resources\Teachers\Schemas;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;

class TeacherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('roster.teachers.section_identity'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('identifier_number')
                                ->label(__('roster.teachers.id_label'))
                                ->placeholder(__('roster.teachers.id_placeholder'))
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: Person::class,
                                    column: 'identifier_number',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', app(CurrentSchool::class)->get())->whereNull('deleted_at')
                                )
                                ->validationMessages([
                                    'unique' => __('roster.teachers.unique_id'),
                                ]),

                            TextInput::make('name')
                                ->label(__('roster.teachers.name'))
                                ->placeholder(__('roster.teachers.name_placeholder'))
                                ->required()
                                ->maxLength(255),

                            TextInput::make('nickname')
                                ->label(__('roster.teachers.nickname'))
                                ->placeholder(__('roster.teachers.nickname_placeholder'))
                                ->maxLength(50)
                                ->helperText(__('roster.teachers.nickname_help')),

                            Select::make('type')
                                ->label(__('roster.teachers.type'))
                                ->options([
                                    'teacher' => __('roster.teachers.type_teacher'),
                                    'staff' => __('roster.teachers.type_staff'),
                                ])
                                ->default('teacher')
                                ->required()
                                ->live(),

                            Select::make('gender')
                                ->label(__('roster.students.gender'))
                                ->options(fn (): array => __('roster.gender'))
                                ->required(),

                            Select::make('status')
                                ->label(__('roster.teachers.status'))
                                ->options([
                                    'active' => __('roster.teachers.status_active'),
                                    'inactive' => __('roster.teachers.status_inactive'),
                                ])
                                ->default('active')
                                ->required(),

                            FileUpload::make('photo_path')
                                ->label(__('roster.teachers.photo'))
                                ->image()
                                ->directory('teachers/photos')
                                ->maxSize(2048)
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make(__('roster.students.section_contact'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('phone')
                                ->label(__('roster.students.phone'))
                                ->tel()
                                ->maxLength(30),

                            TextInput::make('email')
                                ->label(__('roster.students.email'))
                                ->email()
                                ->maxLength(255)
                                ->required(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true) && empty($get('user_id')))
                                ->validationMessages([
                                    'required' => __('roster.teachers.email_required'),
                                ]),
                        ]),
                    ]),

                Section::make(__('roster.teachers.section_account'))
                    ->description(__('roster.teachers.section_account_desc'))
                    ->schema([
                        Toggle::make('create_user_account')
                            ->label(__('roster.teachers.link_account_toggle'))
                            ->default(true)
                            ->helperText(__('roster.teachers.link_account_help'))
                            ->live(),

                        Grid::make(2)
                            ->visible(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true))
                            ->schema([
                                Select::make('user_id')
                                    ->label(__('roster.teachers.link_user_label'))
                                    ->placeholder(__('roster.teachers.link_user_placeholder'))
                                    ->options(function () {
                                        $schoolId = app(CurrentSchool::class)->get();
                                        $query = User::query();
                                        if ($schoolId !== null) {
                                            $query->where('school_id', $schoolId);
                                        }

                                        return $query->pluck('email', 'id')
                                            ->map(fn ($email, $id) => ($u = User::find($id)) ? "{$u->name} ({$email})" : $email)
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->nullable()
                                    ->live()
                                    ->helperText(__('roster.teachers.link_user_help')),

                                Select::make('user_role')
                                    ->label(__('roster.teachers.role_label'))
                                    ->options(function (): array {
                                        $schoolId = app(CurrentSchool::class)->get();
                                        $actor = auth()->user();
                                        $actorHighestOrder = $actor?->getHighestRoleOrder() ?? 100;

                                        $query = Role::query();
                                        if ($schoolId !== null) {
                                            $query->where(function ($q) use ($schoolId) {
                                                $q->where('roles.school_id', $schoolId)
                                                    ->orWhereNull('roles.school_id');
                                            });
                                        }

                                        // Exclude guardian role for teachers/staff
                                        $query->where('roles.name', '!=', RoleEnum::Guardian->value);

                                        // Do not allow assigning roles higher than actor
                                        if (! $actor?->isSuperAdmin()) {
                                            $query->where('roles.order', '>=', $actorHighestOrder)
                                                ->where('roles.name', '!=', RoleEnum::SuperAdmin->value);
                                        }

                                        return $query->orderBy('roles.order', 'asc')
                                            ->get()
                                            ->mapWithKeys(fn ($role) => [
                                                $role->name => RoleEnum::tryFrom($role->name)?->label() ?? (Lang::has('role.roles.'.$role->name)
                                                    ? __("role.roles.{$role->name}")
                                                    : Str::headline($role->name)),
                                            ])
                                            ->toArray();
                                    })
                                    ->default(fn (callable $get): string => $get('type') === 'teacher' ? RoleEnum::HomeroomTeacher->value : RoleEnum::Staff->value)
                                    ->required(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true))
                                    ->helperText(__('roster.teachers.role_help')),

                                TextInput::make('user_password')
                                    ->label(__('roster.teachers.initial_password_label'))
                                    ->password()
                                    ->revealable()
                                    ->default('password123')
                                    ->visible(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true) && empty($get('user_id')))
                                    ->helperText(__('roster.teachers.initial_password_help'))
                                    ->minLength(8),
                            ]),
                    ]),
            ]);
    }
}
