<?php

namespace App\Filament\Resources\ClassGroups\Schemas;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\Grade;
use App\Domain\Roster\Models\Person;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClassGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rombongan Belajar (Kelas)')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Kelas')
                                ->placeholder('misal: 7-A')
                                ->required()
                                ->maxLength(50),

                            Select::make('grade_id')
                                ->label('Tingkat / Jenjang')
                                ->options(fn () => Grade::query()->orderBy('level')->pluck('name', 'id'))
                                ->required()
                                ->searchable(),

                            Select::make('academic_year_id')
                                ->label('Tahun Ajaran')
                                ->options(fn () => AcademicYear::query()->orderBy('start_date', 'desc')->pluck('name', 'id'))
                                ->required()
                                ->searchable(),

                            Select::make('homeroom_teacher_id')
                                ->label('Wali Kelas')
                                ->options(fn () => Person::query()
                                    ->whereIn('type', ['teacher', 'staff'])
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->searchable()
                                ->nullable()
                                ->helperText('Guru yang ditugaskan membina kelas ini.'),
                        ]),
                    ]),
            ]);
    }
}
