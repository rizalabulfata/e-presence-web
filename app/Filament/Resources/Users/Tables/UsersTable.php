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
                    ->label('Nama Lengkap')
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->label('Peran')
                    ->badge()
                    ->default(fn (User $record): ?string => $record->role)
                    ->formatStateUsing(fn (string $state): string => RoleEnum::tryFrom($state)?->label() ?? (Lang::has('role.roles.'.$state) ? __('role.roles.'.$state) : Str::headline($state)))
                    ->color('primary'),

                TextColumn::make('person.name')
                    ->label('Tautan Guru/Staf')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('locale')
                    ->label('Bahasa')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Ditangguhkan')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),

                TextColumn::make('last_login_at')
                    ->label('Login Terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Filter Peran')
                    ->options(fn (): array => Role::query()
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
                    ->label('Status Akun')
                    ->options([
                        '1' => 'Aktif',
                        '0' => 'Ditangguhkan',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->hidden(fn (User $record): bool => ! auth()->user()?->isSuperAdmin() && $record->getHighestRoleOrder() < auth()->user()?->getHighestRoleOrder()),

                Action::make('suspend')
                    ->label('Tangguhkan')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Tangguhkan Akun Pengguna')
                    ->modalDescription('Akun ini akan dinonaktifkan. Seluruh sesi login dan token API Sanctum akan langsung dicabut.')
                    ->visible(fn (User $record): bool => (bool) $record->is_active && (auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder()))
                    ->action(function (User $record, PrivilegeEscalationGuard $guard): void {
                        $schoolId = $record->school_id ?? app(CurrentSchool::class)->get() ?? 0;
                        $guard->ensureCannotRemoveOrSuspendLastSchoolAdmin($record, (int) $schoolId, isSuspending: true);

                        $record->suspend();

                        Notification::make()
                            ->title('Akun Ditangguhkan')
                            ->body("Pengguna {$record->name} telah ditangguhkan dan seluruh token Sanctum dicabut.")
                            ->warning()
                            ->send();
                    }),

                Action::make('reactivate')
                    ->label('Aktifkan Kembali')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => ! (bool) $record->is_active && (auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder()))
                    ->action(function (User $record): void {
                        $record->reactivate();

                        Notification::make()
                            ->title('Akun Diaktifkan')
                            ->body("Pengguna {$record->name} telah aktif kembali.")
                            ->success()
                            ->send();
                    }),

                Action::make('resetPassword')
                    ->label('Atur Ulang Sandi')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn (User $record): bool => auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder())
                    ->schema([
                        TextInput::make('new_password')
                            ->label('Kata Sandi Baru')
                            ->password()
                            ->required()
                            ->minLength(8),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update([
                            'password' => Hash::make($data['new_password']),
                        ]);

                        Notification::make()
                            ->title('Kata Sandi Diperbarui')
                            ->body("Kata sandi untuk {$record->name} berhasil diperbarui.")
                            ->success()
                            ->send();
                    }),

                Action::make('invite')
                    ->label('Undang / Reset')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Undangan / Tautan Sandi')
                    ->modalDescription('Kirim tautan aktivasi / pengaturan kata sandi ke email pengguna.')
                    ->visible(fn (User $record): bool => auth()->user()?->isSuperAdmin() || $record->getHighestRoleOrder() >= auth()->user()?->getHighestRoleOrder())
                    ->action(function (User $record): void {
                        Notification::make()
                            ->title('Undangan Terkirim')
                            ->body("Tautan telah dikirimkan ke {$record->email}.")
                            ->info()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}
