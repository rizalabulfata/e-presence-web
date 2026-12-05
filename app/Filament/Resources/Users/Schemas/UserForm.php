<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                Section::make(__('admin.users.section_info'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('admin.users.name'))
                                ->required()
                                ->maxLength(255),

                            TextInput::make('email')
                                ->label(__('admin.users.email'))
                                ->email()
                                ->required()
                                ->unique(
                                    User::class,
                                    'email',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'),
                                )
                                ->maxLength(255),

                            TextInput::make('phone')
                                ->label(__('admin.users.phone'))
                                ->tel()
                                ->maxLength(20),

                            Select::make('locale')
                                ->label(__('admin.users.locale'))
                                ->options([
                                    'id' => __('admin.users.locale_id'),
                                    'en' => __('admin.users.locale_en'),
                                ])
                                ->default('id')
                                ->required(),

                            TextInput::make('password')
                                ->label(__('admin.users.password'))
                                ->password()
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->minLength(8),

                            Toggle::make('is_active')
                                ->label(__('admin.users.is_active'))
                                ->default(true)
                                ->helperText(__('admin.users.suspended_help')),
                        ]),
                    ]),

                Section::make(__('admin.users.section_roles'))
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('roles')
                                ->label(__('admin.users.roles'))
                                ->relationship(
                                    'roles',
                                    'name',
                                    modifyQueryUsing: function ($query) use ($schoolId) {
                                        $actor = auth()->user();
                                        $actorHighestOrder = $actor?->getHighestRoleOrder() ?? 100;

                                        if ($schoolId !== null) {
                                            $query->where(function ($q) use ($schoolId) {
                                                $q->where('roles.school_id', $schoolId)
                                                    ->orWhereNull('roles.school_id');
                                            });
                                        }

                                        // A user who can assign another role cannot assign any role upper than himself
                                        if (! $actor?->isSuperAdmin()) {
                                            $query->where('roles.order', '>=', $actorHighestOrder);
                                        }

                                        return $query->orderBy('roles.order', 'asc');
                                    }
                                )
                                ->getOptionLabelFromRecordUsing(fn ($record) => RoleEnum::tryFrom($record->name)?->label() ?? (Lang::has('role.roles.'.$record->name)
                                    ? __("role.roles.{$record->name}")
                                    : Str::headline($record->name)))
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->helperText(__('admin.users.roles_help')),

                            Select::make('person_id')
                                ->label(__('admin.users.person_link'))
                                ->options(function () use ($schoolId): array {
                                    $query = Person::query()->whereIn('type', ['teacher', 'staff']);
                                    if ($schoolId !== null) {
                                        $query->where('school_id', $schoolId);
                                    }

                                    return $query->pluck('name', 'id')->toArray();
                                })
                                ->searchable()
                                ->nullable()
                                ->helperText(__('admin.users.person_link_help')),
                        ]),
                    ]),
            ]);
    }
}
