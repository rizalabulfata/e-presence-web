<?php

namespace App\Filament\Resources\Teachers\Schemas;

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
                                ->required()
                                ->live(),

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
                                ->maxLength(255)
                                ->required(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true) && empty($get('user_id')))
                                ->validationMessages([
                                    'required' => 'Alamat email wajib diisi untuk pembuatan akun pengguna login.',
                                ]),
                        ]),
                    ]),

                Section::make('Akun Pengguna & Akses Portal')
                    ->description('Otomatis menghubungkan guru atau staf ini dengan akun pengguna (User) untuk login sistem.')
                    ->schema([
                        Toggle::make('create_user_account')
                            ->label('Hubungkan ke Akun Pengguna (User Account)')
                            ->default(true)
                            ->helperText('Otomatis membuat atau menautkan akun pengguna (User) agar guru/staf dapat login ke aplikasi.')
                            ->live(),

                        Grid::make(2)
                            ->visible(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true))
                            ->schema([
                                Select::make('user_id')
                                    ->label('Tautkan ke Pengguna yang Ada (Opsional)')
                                    ->placeholder('(Otomatis buat akun baru dari Nama & Email)')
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
                                    ->helperText('Pilih jika pengguna sudah memiliki akun, atau biarkan kosong untuk membuat akun baru secara otomatis.'),

                                Select::make('user_role')
                                    ->label('Peran Akses (Role)')
                                    ->options([
                                        'homeroom_teacher' => 'Wali Kelas (Guru & Wali Kelas)',
                                        'staff' => 'Staff (Staf TU, Admin Presensi & Operator)',
                                    ])
                                    ->default(fn (callable $get): string => $get('type') === 'teacher' ? 'homeroom_teacher' : 'staff')
                                    ->visible(fn (callable $get): bool => empty($get('user_id')))
                                    ->required(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true) && empty($get('user_id')))
                                    ->helperText('Peran akses yang akan diberikan pada akun pengguna baru.'),

                                TextInput::make('user_password')
                                    ->label('Kata Sandi Awal')
                                    ->password()
                                    ->revealable()
                                    ->default('password123')
                                    ->visible(fn (callable $get): bool => empty($get('user_id')))
                                    ->helperText('Kata sandi awal untuk login (bawaan: password123).')
                                    ->minLength(8),
                            ]),
                    ]),
            ]);
    }
}
