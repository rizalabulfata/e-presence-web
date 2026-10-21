<?php

namespace App\Filament\Resources\Guardians\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GuardianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Orang Tua / Wali')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Lengkap Wali')
                                ->required()
                                ->maxLength(255),

                            Select::make('relationship')
                                ->label('Hubungan Keluarga')
                                ->options([
                                    'ayah' => 'Ayah',
                                    'ibu' => 'Ibu',
                                    'wali' => 'Wali',
                                    'kakak' => 'Kakak / Saudara',
                                ])
                                ->required(),

                            TextInput::make('phone')
                                ->label('Nomor WhatsApp / Telepon')
                                ->tel()
                                ->required()
                                ->maxLength(30)
                                ->helperText('Nomor ini digunakan untuk login aplikasi orang tua dan menerima notifikasi OTP/presensi.'),

                            TextInput::make('email')
                                ->label('Alamat Email')
                                ->email()
                                ->maxLength(255),

                            Textarea::make('address')
                                ->label('Alamat Domisili')
                                ->rows(3)
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }
}
