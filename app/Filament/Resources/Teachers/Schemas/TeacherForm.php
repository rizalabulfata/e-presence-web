<?php

namespace App\Filament\Resources\Teachers\Schemas;

use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class TeacherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Guru / Staf')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('identifier_number')
                                ->label('NIP / NUPTK / ID Pegawai')
                                ->placeholder('misal: NIP-198501012010011001')
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: Person::class,
                                    column: 'identifier_number',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', app(CurrentSchool::class)->get())
                                )
                                ->validationMessages([
                                    'unique' => 'NIP / ID Pegawai ini sudah terdaftar untuk guru/staf lain di sekolah Anda.',
                                ]),

                            TextInput::make('name')
                                ->label('Nama Lengkap & Gelar')
                                ->placeholder('misal: Drs. Bambang Suryono, M.Pd')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('nickname')
                                ->label('Nama Panggilan / Sapaan')
                                ->placeholder('cth. Pak Bambang')
                                ->maxLength(50)
                                ->helperText('Nama sapaan singkat untuk notifikasi dan sistem kehadiran.'),

                            Select::make('type')
                                ->label('Jenis Kepegawaian')
                                ->options([
                                    'teacher' => 'Guru / Tenaga Pendidik',
                                    'staff' => 'Tenaga Kependidikan / Staf Tata Usaha',
                                ])
                                ->default('teacher')
                                ->required(),

                            Select::make('gender')
                                ->label('Jenis Kelamin')
                                ->options([
                                    'male' => 'Laki-laki',
                                    'female' => 'Perempuan',
                                ])
                                ->required(),

                            Select::make('status')
                                ->label('Status Kepegawaian')
                                ->options([
                                    'active' => 'Aktif',
                                    'inactive' => 'Tidak Aktif / Pensiun',
                                ])
                                ->default('active')
                                ->required(),

                            FileUpload::make('photo_path')
                                ->label('Foto Profil')
                                ->image()
                                ->directory('teachers/photos')
                                ->maxSize(2048)
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Kontak & Komunikasi')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('phone')
                                ->label('Nomor Telepon / WhatsApp')
                                ->tel()
                                ->maxLength(30),

                            TextInput::make('email')
                                ->label('Alamat Email')
                                ->email()
                                ->maxLength(255),
                        ]),
                    ]),
            ]);
    }
}
