<?php

namespace App\Filament\Resources\AcademicYears\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AcademicYearForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Tahun Ajaran')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Tahun Ajaran')
                                ->placeholder('2026/2027')
                                ->required()
                                ->maxLength(50),
                            Toggle::make('is_active')
                                ->label('Tahun Ajaran Aktif Saat Ini')
                                ->default(false)
                                ->helperText('Mengaktifkan tahun ini sebagai periode aktif akademik.'),
                            DatePicker::make('start_date')
                                ->label('Tanggal Mulai')
                                ->required(),
                            DatePicker::make('end_date')
                                ->label('Tanggal Selesai')
                                ->required(),
                        ]),
                    ]),
            ]);
    }
}
