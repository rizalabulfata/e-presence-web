<?php

namespace App\Filament\Resources\Teachers\Tables;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class TeachersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label(__('roster.students.col_photo'))
                    ->circular()
                    ->defaultImageUrl(fn () => 'https://ui-avatars.com/api/?background=4f46e5&color=fff&name=Teacher'),
                TextColumn::make('identifier_number')
                    ->label(__('roster.teachers.col_id'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label(__('roster.students.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('activeCard.card_number')
                    ->label(__('roster.students.col_card_number'))
                    ->state(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if (! $card) {
                            return null;
                        }

                        return ! empty($card->card_number)
                            ? $card->card_number
                            : (! empty($card->raw_preview) ? "UID: {$card->raw_preview}" : __('roster.students.no_physical_number'));
                    })
                    ->description(function (Person $record): ?string {
                        $card = $record->activeCard;
                        if ($card && ! empty($card->card_number) && ! empty($card->raw_preview)) {
                            return "UID: {$card->raw_preview}";
                        }

                        return null;
                    })
                    ->placeholder(__('roster.students.no_card_placeholder'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('activeCard', function (Builder $q) use ($search) {
                            $q->where('card_number', 'like', "%{$search}%")
                                ->orWhere('raw_preview', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy(
                            Identifier::selectRaw('COALESCE(card_number, raw_preview)')
                                ->whereColumn('person_id', 'persons.id')
                                ->where('type', 'rfid_card')
                                ->where('status', 'active')
                                ->whereNull('deleted_at')
                                ->limit(1),
                            $direction
                        );
                    }),
                TextColumn::make('activeCard.status')
                    ->label(__('roster.students.col_card_status'))
                    ->badge()
                    ->state(fn (Person $record): string => $record->activeCard?->status ?? 'none')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'none' => __('roster.students.no_card_badge'),
                        default => IdentifierStatus::tryFrom($state)?->label() ?? ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'none' => 'gray',
                        default => IdentifierStatus::tryFrom($state)?->color() ?? 'gray',
                    }),
                TextColumn::make('type')
                    ->label(__('roster.teachers.col_position'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'teacher' => __('roster.teachers.pos_teacher'),
                        'staff' => __('roster.teachers.pos_staff'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'teacher' => 'success',
                        'staff' => 'info',
                        default => 'secondary',
                    }),
                TextColumn::make('gender')
                    ->label(__('roster.students.col_gender_short'))
                    ->formatStateUsing(fn (string $state): string => $state === 'male' ? __('roster.students.gender_short_male') : __('roster.students.gender_short_female'))
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning'),
                TextColumn::make('phone')
                    ->label(__('roster.teachers.col_phone'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user.email')
                    ->label(__('roster.teachers.col_account'))
                    ->placeholder(__('roster.teachers.no_account_placeholder'))
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                TextColumn::make('user.role')
                    ->label(__('roster.teachers.col_role'))
                    ->placeholder('-')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? (Lang::has('role.roles.'.$state) ? __('role.roles.'.$state) : Str::headline($state)) : '-')
                    ->color('primary'),
                TextColumn::make('status')
                    ->label(__('admin.common.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'active' ? __('roster.status.active') : __('roster.status.inactive'))
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'teacher' => __('roster.teachers.pos_teacher'),
                        'staff' => __('roster.teachers.pos_staff'),
                    ])
                    ->label(__('roster.teachers.filter_position')),
                SelectFilter::make('card_status')
                    ->label(__('roster.students.filter_card_status'))
                    ->options([
                        'has_active' => __('roster.students.card_has_active'),
                        'no_card' => __('roster.students.card_none'),
                        'suspended' => __('roster.students.card_suspended'),
                        'blocked' => __('roster.students.card_blocked'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'has_active' => $query->whereHas('cards', fn ($q) => $q->where('status', 'active')),
                            'no_card' => $query->whereDoesntHave('cards', fn ($q) => $q->where('status', 'active')),
                            'suspended' => $query->whereHas('cards', fn ($q) => $q->where('status', 'suspended')),
                            'blocked' => $query->whereHas('cards', fn ($q) => $q->where('status', 'blocked')),
                            default => $query,
                        };
                    }),
                SelectFilter::make('status')
                    ->options([
                        'active' => __('roster.status.active'),
                        'inactive' => __('roster.status.inactive'),
                    ])
                    ->label(__('roster.students.filter_status')),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('createUser')
                    ->label(__('roster.teachers.create_user_action'))
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->visible(fn (Person $record): bool => $record->user_id === null)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('roster.teachers.username_label'))
                            ->default(fn (Person $record): string => $record->name)
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('roster.students.email'))
                            ->email()
                            ->default(fn (Person $record): ?string => $record->email)
                            ->required()
                            ->unique(User::class, 'email', modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at'))
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label(__('roster.teachers.phone_label'))
                            ->tel()
                            ->default(fn (Person $record): ?string => $record->phone),

                        Select::make('role')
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

                                $query->where('roles.name', '!=', RoleEnum::Guardian->value);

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
                            ->default(fn (Person $record): string => $record->type === 'teacher' ? RoleEnum::HomeroomTeacher->value : RoleEnum::Staff->value)
                            ->required(),

                        TextInput::make('password')
                            ->label(__('roster.teachers.initial_password_label'))
                            ->password()
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (Person $record, array $data): void {
                        $user = User::create([
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'phone' => $data['phone'] ?? null,
                            'password' => Hash::make($data['password']),
                            'school_id' => $record->school_id,
                            'role' => $data['role'],
                            'locale' => 'id',
                            'is_active' => true,
                        ]);

                        if (function_exists('setPermissionsTeamId')) {
                            setPermissionsTeamId($record->school_id);
                        }

                        $user->assignRole($data['role']);

                        if ($record->school_id !== null) {
                            DB::table('model_has_roles')
                                ->where('model_type', $user->getMorphClass())
                                ->where('model_id', $user->id)
                                ->whereNull('school_id')
                                ->update(['school_id' => $record->school_id]);
                        }

                        $record->update(['user_id' => $user->id]);

                        $roleLabel = Lang::has('role.roles.'.$data['role'])
                            ? __('role.roles.'.$data['role'])
                            : $data['role'];

                        Notification::make()
                            ->title(__('roster.teachers.notif_user_created_title'))
                            ->body(__('roster.teachers.notif_user_created_body', [
                                'name' => $record->name,
                                'role' => $roleLabel,
                            ]))
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_block_cards')
                        ->label(__('roster.students.bulk_block_label'))
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('roster.students.bulk_block_heading'))
                        ->modalDescription(__('roster.teachers.bulk_block_desc'))
                        ->schema([
                            TextInput::make('reason')
                                ->label(__('roster.students.block_reason_label'))
                                ->placeholder(__('roster.teachers.block_reason_placeholder'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (Collection $records, array $data, CardService $cardService): void {
                            $count = 0;
                            foreach ($records as $person) {
                                $activeCard = $person->cards()->where('status', IdentifierStatus::Active->value)->first();
                                if ($activeCard) {
                                    $cardService->block($activeCard, $data['reason'], CardChannel::Admin, auth()->user());
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title(__('roster.students.bulk_block_done', ['count' => $count]))
                                ->danger()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.block') ?? false)),

                    BulkAction::make('bulk_retire_cards')
                        ->label(__('roster.students.bulk_retire_label'))
                        ->icon(Heroicon::OutlinedArchiveBoxXMark)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading(__('roster.students.bulk_retire_heading'))
                        ->modalDescription(__('roster.teachers.bulk_retire_desc'))
                        ->schema([
                            TextInput::make('reason')
                                ->label(__('roster.students.retire_reason_label'))
                                ->default(fn (): string => __('roster.teachers.retire_reason_default'))
                                ->required()
                                ->maxLength(255),
                        ])
                        ->action(function (Collection $records, array $data, CardService $cardService): void {
                            $count = 0;
                            foreach ($records as $person) {
                                $activeCard = $person->cards()->where('status', IdentifierStatus::Active->value)->first();
                                if ($activeCard) {
                                    $cardService->retire($activeCard, $data['reason'], CardChannel::Admin, auth()->user());
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title(__('roster.students.bulk_retire_done', ['count' => $count]))
                                ->success()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.retire') ?? false)),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
