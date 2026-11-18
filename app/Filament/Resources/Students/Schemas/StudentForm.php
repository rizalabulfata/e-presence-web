<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Siswa')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('identifier_number')
                                ->label('Nomor Induk Siswa (NIS / NISN)')
                                ->placeholder('misal: NIS-2026-0001')
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: Person::class,
                                    column: 'identifier_number',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', app(CurrentSchool::class)->get())->whereNull('deleted_at')
                                )
                                ->validationMessages([
                                    'unique' => 'NIS / NISN ini sudah terdaftar untuk siswa lain di sekolah Anda.',
                                ]),

                            TextInput::make('name')
                                ->label('Nama Lengkap')
                                ->placeholder('Nama lengkap siswa sesuai akta')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('nickname')
                                ->label('Nama Panggilan')
                                ->placeholder('cth. Budi / Faris')
                                ->maxLength(50)
                                ->helperText('Nama pendek untuk sapaan hangat pada aplikasi wali murid dan notifikasi push.'),

                            Select::make('gender')
                                ->label('Jenis Kelamin')
                                ->options([
                                    'male' => 'Laki-laki',
                                    'female' => 'Perempuan',
                                ])
                                ->required(),

                            Select::make('class_group_id')
                                ->label('Rombongan Belajar (Kelas)')
                                ->options(fn () => ClassGroup::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required(),

                            Select::make('status')
                                ->label('Status Siswa')
                                ->options([
                                    'active' => 'Aktif',
                                    'inactive' => 'Tidak Aktif',
                                    'graduated' => 'Lulus',
                                    'transferred' => 'Pindah',
                                ])
                                ->default('active')
                                ->required(),

                            FileUpload::make('photo_path')
                                ->label('Foto Siswa')
                                ->image()
                                ->directory('students/photos')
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
