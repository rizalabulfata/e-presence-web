<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                Section::make('Informasi Pengguna')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Lengkap')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('email')
                                ->label('Alamat Email')
                                ->email()
                                ->required()
                                ->unique(
                                    User::class,
                                    'email',
                                    ignoreRecord: true,
                                )
                                ->maxLength(255),

                            TextInput::make('phone')
                                ->label('Nomor Telepon')
                                ->tel()
                                ->maxLength(20),

                            Select::make('locale')
                                ->label('Bahasa / Bahasa Antarmuka')
                                ->options([
                                    'id' => 'Bahasa Indonesia',
                                    'en' => 'English',
                                ])
                                ->default('id')
                                ->required(),

                            TextInput::make('password')
                                ->label('Kata Sandi')
                                ->password()
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->minLength(8),

                            Toggle::make('is_active')
                                ->label('Status Aktif')
                                ->default(true)
                                ->helperText('Pengguna yang ditangguhkan tidak dapat masuk ke sistem.'),
                        ]),
                    ]),

                Section::make('Peran & Akses')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('roles')
                                ->label('Peran (Roles)')
                                ->relationship(
                                    'roles',
                                    'name',
                                    modifyQueryUsing: fn ($query) => $schoolId !== null
                                        ? $query->where(function ($q) use ($schoolId) {
                                            $q->where('roles.school_id', $schoolId)
                                                ->orWhereNull('roles.school_id');
                                        })
                                        : $query
                                )
                                ->multiple()
                                ->preload()
                                ->searchable(),

                            Select::make('person_id')
                                ->label('Tautkan ke Guru / Staf (Person)')
                                ->options(function () use ($schoolId): array {
                                    $query = Person::query()->whereIn('type', ['teacher', 'staff']);
                                    if ($schoolId !== null) {
                                        $query->where('school_id', $schoolId);
                                    }

                                    return $query->pluck('name', 'id')->toArray();
                                })
                                ->searchable()
                                ->nullable()
                                ->helperText('Hubungkan akun login ini dengan catatan guru atau staf di sekolah.'),
                        ]),
                    ]),
            ]);
    }
}
