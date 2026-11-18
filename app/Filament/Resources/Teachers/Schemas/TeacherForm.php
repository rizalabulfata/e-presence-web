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
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', app(CurrentSchool::class)->get())->whereNull('deleted_at')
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
                                    ->helperText('Peran akses yang diberikan pada akun pengguna ini (misal: Wali Kelas, Staf TU, atau Administrator Sekolah).'),

                                TextInput::make('user_password')
                                    ->label('Kata Sandi Awal')
                                    ->password()
                                    ->revealable()
                                    ->default('password123')
                                    ->visible(fn (callable $get): bool => (bool) ($get('create_user_account') ?? true) && empty($get('user_id')))
                                    ->helperText('Kata sandi awal untuk login jika membuat akun baru (bawaan: password123).')
                                    ->minLength(8),
                            ]),
                    ]),
            ]);
    }
}
