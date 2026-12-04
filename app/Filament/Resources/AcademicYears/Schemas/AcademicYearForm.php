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
                Section::make(__('academic.years.section_info'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('academic.years.name'))
                                ->placeholder(__('academic.years.name_placeholder'))
                                ->required()
                                ->maxLength(50)
                                ->unique(
                                    table: AcademicYear::class,
                                    column: 'name',
                                    ignoreRecord: true,
                                    modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', $schoolId)->whereNull('deleted_at')
                                )
                                ->validationMessages([
                                    'unique' => __('academic.years.unique_name'),
                                ]),
                            Toggle::make('is_active')
                                ->label(__('academic.years.is_active'))
                                ->default(false)
                                ->helperText(__('academic.years.is_active_help'))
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
                                            $fail(__('academic.years.overlap_active_error', [
                                                'name' => $overlappingActive->name,
                                                'start' => $overlappingActive->start_date->format('d/m/Y'),
                                                'end' => $overlappingActive->end_date->format('d/m/Y'),
                                            ]));
                                        }
                                    },
                                ]),
                            DatePicker::make('start_date')
                                ->label(__('academic.years.start_date'))
                                ->required()
                                ->live(),
                            DatePicker::make('end_date')
                                ->label(__('academic.years.end_date'))
                                ->required()
                                ->afterOrEqual('start_date')
                                ->validationMessages([
                                    'after_or_equal' => __('academic.years.end_after_start'),
                                ])
                                ->live(),
                        ]),
                    ]),
            ]);
    }
}
