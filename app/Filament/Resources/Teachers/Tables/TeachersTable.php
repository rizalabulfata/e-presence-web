<?php

namespace App\Filament\Resources\Teachers\Tables;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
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
use Illuminate\Support\Facades\Hash;

class TeachersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(fn () => 'https://ui-avatars.com/api/?background=4f46e5&color=fff&name=Teacher'),
                TextColumn::make('identifier_number')
                    ->label('NIP / ID')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('activeCard.card_number')
                    ->label('No. Kartu RFID')
                    ->placeholder('Belum ada kartu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('activeCard.status')
                    ->label('Status Kartu')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? (IdentifierStatus::tryFrom($state)?->label() ?? $state) : 'Tanpa Kartu')
                    ->color(fn ($state) => $state ? (IdentifierStatus::tryFrom($state)?->color() ?? 'gray') : 'danger'),
                TextColumn::make('type')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'teacher' => 'Guru',
                        'staff' => 'Staf TU',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'teacher' => 'success',
                        'staff' => 'info',
                        default => 'secondary',
                    }),
                TextColumn::make('gender')
                    ->label('L/P')
                    ->formatStateUsing(fn (string $state): string => $state === 'male' ? 'L' : 'P')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning'),
                TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user.email')
                    ->label('Akun Login')
                    ->placeholder('Belum ada akun')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'teacher' => 'Guru',
                        'staff' => 'Staf TU',
                    ])
                    ->label('Filter Peran'),
                SelectFilter::make('card_status')
                    ->label('Status Kartu RFID')
                    ->options([
                        'has_active' => 'Memiliki Kartu Aktif',
                        'no_card' => 'Belum Memiliki Kartu',
                        'suspended' => 'Kartu Ditangguhkan',
                        'blocked' => 'Kartu Diblokir',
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
                        'active' => 'Aktif',
                        'inactive' => 'Tidak Aktif',
                    ])
                    ->label('Filter Status'),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('createUser')
                    ->label('Buat Akun')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->visible(fn (Person $record): bool => $record->user_id === null)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Pengguna')
                            ->default(fn (Person $record): string => $record->name)
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Alamat Email')
                            ->email()
                            ->default(fn (Person $record): ?string => $record->email)
                            ->required()
                            ->unique(User::class, 'email')
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Nomor Telepon')
                            ->tel()
                            ->default(fn (Person $record): ?string => $record->phone),

                        Select::make('role')
                            ->label('Peran (Role)')
                            ->options([
                                'homeroom_teacher' => 'Wali Kelas (Homeroom Teacher)',
                                'subject_teacher' => 'Guru Mata Pelajaran (Subject Teacher)',
                                'staff' => 'Staf / Tenaga Kependidikan',
                                'attendance_admin' => 'Admin Presensi (TU)',
                            ])
                            ->default(fn (Person $record): string => $record->type === 'teacher' ? 'subject_teacher' : 'staff')
                            ->required(),

                        TextInput::make('password')
                            ->label('Kata Sandi Awal')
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
                        $record->update(['user_id' => $user->id]);

                        Notification::make()
                            ->title('Akun Berhasil Dibuat')
                            ->body("Akun login untuk {$record->name} dengan peran {$data['role']} telah dibuat.")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_block_cards')
                        ->label('Blokir Kartu Massal')
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Blokir Kartu Massal')
                        ->modalDescription('Semua kartu aktif milik pegawai/guru terpilih akan diblokir permanen.')
                        ->schema([
                            TextInput::make('reason')
                                ->label('Alasan Pemblokiran')
                                ->placeholder('cth. Mutasi atau pembatalan kartu')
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
                                ->title("{$count} kartu aktif berhasil diblokir.")
                                ->danger()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.block') ?? false)),

                    BulkAction::make('bulk_retire_cards')
                        ->label('Purnatugaskan (Retire) Kartu')
                        ->icon(Heroicon::OutlinedArchiveBoxXMark)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Purnatugaskan Kartu Massal')
                        ->modalDescription('Semua kartu aktif milik pegawai/guru terpilih akan dinonaktifkan (retired), misalnya karena pensiun atau mutasi.')
                        ->schema([
                            TextInput::make('reason')
                                ->label('Alasan Pensiun/Purnatugas')
                                ->default('Pensiun / Resign')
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
                                ->title("{$count} kartu aktif berhasil dipurnatugaskan (retired).")
                                ->success()
                                ->send();
                        })
                        ->visible(fn (): bool => auth()->user()?->isSuperAdmin() || auth()->user()?->isSchoolAdmin() || (auth()->user()?->can('identifier.retire') ?? false)),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
