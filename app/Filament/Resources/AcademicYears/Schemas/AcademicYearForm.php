<?php

namespace App\Filament\Resources\AcademicYears\Schemas;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Shared\Contracts\CurrentSchool;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class AcademicYearForm
{
    public static function configure(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                Section::make('Informasi Tahun Ajaran')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Tahun Ajaran')
                                ->placeholder('2026/2027')
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: AcademicYear::class,
                                    column: 'name',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', $schoolId)->whereNull('deleted_at')
                                )
                                ->validationMessages([
                                    'unique' => 'Nama tahun ajaran ini sudah terdaftar di sekolah Anda.',
                                ]),
                            Toggle::make('is_active')
                                ->label('Tahun Ajaran Aktif Saat Ini')
                                ->default(false)
                                ->helperText('Mengaktifkan tahun ini sebagai periode aktif akademik.')
                                ->rules([
                                    fn (callable $get, ?AcademicYear $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record, $schoolId) {
                                        if (! $value) {
                                            return;
                                        }

                                        $startDate = $get('start_date');
                                        $endDate = $get('end_date');

                                        if (! $startDate || ! $endDate) {
                                            return;
                                        }

                                        $overlappingActive = AcademicYear::withoutSchoolScope()
                                            ->where('school_id', $schoolId)
                                            ->where('is_active', true)
                                            ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                            ->where(function ($q) use ($startDate, $endDate) {
                                                $q->where('start_date', '<=', $endDate)
                                                    ->where('end_date', '>=', $startDate);
                                            })
                                            ->first();

                                        if ($overlappingActive) {
                                            $fail("Hanya boleh ada 1 tahun ajaran aktif pada rentang waktu yang sama. Tahun ajaran '{$overlappingActive->name}' ({$overlappingActive->start_date->format('d/m/Y')} - {$overlappingActive->end_date->format('d/m/Y')}) sedang aktif pada periode ini.");
                                        }
                                    },
                                ]),
                            DatePicker::make('start_date')
                                ->label('Tanggal Mulai')
                                ->required()
                                ->live(),
                            DatePicker::make('end_date')
                                ->label('Tanggal Selesai')
                                ->required()
                                ->afterOrEqual('start_date')
                                ->validationMessages([
                                    'after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
                                ])
                                ->live(),
                        ]),
                    ]),
            ]);
    }
}
