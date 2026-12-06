<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Domain\Authorization\Enums\RoleEnum;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.users.name'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('phone')
                    ->label(__('admin.users.col_phone'))
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->label(__('admin.users.col_role'))
                    ->badge()
                    ->default(fn (User $record): ?string => $record->role)
                    ->formatStateUsing(fn (string $state): string => RoleEnum::tryFrom($state)?->label() ?? (Lang::has('role.roles.'.$state) ? __('role.roles.'.$state) : Str::headline($state)))
                    ->color('primary'),

                TextColumn::make('person.name')
                    ->label(__('admin.users.col_person'))
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('locale')
                    ->label(__('admin.users.col_locale'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),

                TextColumn::make('is_active')
                    ->label(__('admin.common.status'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('admin.users.status_active') : __('admin.users.status_suspended'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                TextColumn::make('last_login_at')
                    ->label(__('admin.users.col_last_login'))
                    ->dateTime('d M Y H:i')
                    ->placeholder(__('admin.users.never_logged_in'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.users.filter_role'))
                    ->options(fn (): array => Role::query()
                        ->select(['name', 'order'])
                        ->orderBy('order', 'asc')
                        ->get()
                        ->mapWithKeys(fn ($r) => [
                            $r->name => RoleEnum::tryFrom($r->name)?->label() ?? (Lang::has('role.roles.'.$r->name)
                                ? __("role.roles.{$r->name}")
                                : Str::headline($r->name)),
                        ])
                        ->toArray()
                    ),

                SelectFilter::make('is_active')
                    ->label(__('admin.users.filter_status'))
                    ->options([
                        '1' => __('admin.users.status_active'),
                        '0' => __('admin.users.status_suspended'),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->hidden(fn (User $record): bool => ! auth()->user()?->isSuperAdmin() && $record->getHighestRoleOrder() < auth()->user()?->getHighestRoleOrder()),

                Action::make('suspend')
                    ->label(__('admin.users.action_suspend'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.users.modal_suspend_heading'))
                    ->modalDescription(__('admin.users.modal_suspend_desc'))
                    ->visible(fn (User $record): bool => (bool) $record->is_active && (auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder()))
                    ->action(function (User $record, PrivilegeEscalationGuard $guard): void {
                        $schoolId = $record->school_id ?? app(CurrentSchool::class)->get() ?? 0;
                        $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($record, (int) $schoolId, isSuspending: true);

                        $record->suspend();

                        Notification::make()
                            ->title(__('admin.users.notif_suspended_title'))
                            ->body(__('admin.users.notif_suspended_body', ['name' => $record->name]))
                            ->warning()
                            ->send();
                    }),

                Action::make('reactivate')
                    ->label(__('admin.users.action_reactivate'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => ! (bool) $record->is_active && (auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder()))
                    ->action(function (User $record): void {
                        $record->reactivate();

                        Notification::make()
                            ->title(__('admin.users.notif_reactivated_title'))
                            ->body(__('admin.users.notif_reactivated_body', ['name' => $record->name]))
                            ->success()
                            ->send();
                    }),

                Action::make('resetPassword')
                    ->label(__('admin.users.action_reset_password'))
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (User $record): bool => auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder())
                    ->schema([
                        TextInput::make('new_password')
                            ->label(__('admin.users.new_password'))
                            ->password()
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update([
                            'password' => Hash::make($data['new_password']),
                        ]);

                        Notification::make()
                            ->title(__('admin.users.notif_password_title'))
                            ->body(__('admin.users.notif_password_body', ['name' => $record->name]))
                            ->success()
                            ->send();
                    }),

                Action::make('invite')
                    ->label(__('admin.users.action_invite'))
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading(__('admin.users.modal_invite_heading'))
                    ->modalDescription(__('admin.users.modal_invite_desc'))
                    ->visible(fn (User $record): bool => auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder())
                    ->action(function (User $record): void {
                        Notification::make()
                            ->title(__('admin.users.notif_invite_title'))
                            ->body(__('admin.users.notif_invite_body', ['email' => $record->email]))
                            ->info()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
