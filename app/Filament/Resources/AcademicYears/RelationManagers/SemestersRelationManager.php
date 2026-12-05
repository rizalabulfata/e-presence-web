<?php

namespace App\Filament\Resources\AcademicYears\RelationManagers;

use App\Domain\Academic\Models\Semester;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class SemestersRelationManager extends RelationManager
{
    protected static string $relationship = 'semesters';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.semesters.title');
    }

    public function form(Schema $schema): Schema
    {
        $academicYear = $this->getOwnerRecord();

        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('academic.semesters.name'))
                    ->placeholder(__('academic.semesters.name_placeholder'))
                    ->required()
                    ->maxLength(50),
                TextInput::make('order')
                    ->label(__('academic.semesters.order'))
                    ->numeric()
                    ->default(fn () => (Semester::where('academic_year_id', $academicYear->id)->max('order') ?? 0) + 1)
                    ->required()
                    ->unique(
                        table: Semester::class,
                        column: 'order',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('academic_year_id', $academicYear->id)->whereNull('deleted_at')
                    )
                    ->validationMessages([
                        'unique' => __('academic.semesters.unique_order'),
                    ]),
                DatePicker::make('start_date')
                    ->label(__('academic.semesters.start_date'))
                    ->required()
                    ->minDate(fn () => $academicYear->start_date)
                    ->maxDate(fn () => $academicYear->end_date)
                    ->live(),
                DatePicker::make('end_date')
                    ->label(__('academic.semesters.end_date'))
                    ->required()
                    ->default(fn () => $academicYear->end_date)
                    ->minDate(fn (callable $get) => $get('start_date') ?: $academicYear->start_date)
                    ->maxDate(fn () => $academicYear->end_date)
                    ->afterOrEqual('start_date')
                    ->validationMessages([
                        'after_or_equal' => __('academic.semesters.end_after_start'),
                        'before_or_equal' => __('academic.semesters.end_before_year'),
                    ])
                    ->rules([
                        fn (callable $get, ?Semester $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record, $academicYear) {
                            $startDate = $get('start_date');
                            $endDate = $value;

                            if (! $startDate || ! $endDate) {
                                return;
                            }

                            // 1. Must be within the academic year bounds
                            if ($academicYear->start_date && $academicYear->end_date) {
                                $acadStart = $academicYear->start_date->toDateString();
                                $acadEnd = $academicYear->end_date->toDateString();

                                if ($startDate < $acadStart || $endDate > $acadEnd) {
                                    $fail(__('academic.semesters.within_year_error', [
                                        'start' => $academicYear->start_date->format('d/m/Y'),
                                        'end' => $academicYear->end_date->format('d/m/Y'),
                                    ]));

                                    return;
                                }
                            }

                            // 2. Must not overlap with another semester in the same academic year
                            $overlap = Semester::where('academic_year_id', $academicYear->id)
                                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                ->where(function ($q) use ($startDate, $endDate) {
                                    $q->where('start_date', '<=', $endDate)
                                        ->where('end_date', '>=', $startDate);
                                })
                                ->first();

                            if ($overlap) {
                                $fail(__('academic.semesters.overlap_error', [
                                    'name' => $overlap->name,
                                    'start' => $overlap->start_date->format('d/m/Y'),
                                    'end' => $overlap->end_date->format('d/m/Y'),
                                ]));
                            }
                        },
                    ])
                    ->live(),
                Toggle::make('is_active')
                    ->label(__('academic.semesters.is_active'))
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('order')
                    ->label(__('academic.semesters.order'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.semesters.col_name'))
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label(__('academic.semesters.col_start'))
                    ->date('d M Y'),
                TextColumn::make('end_date')
                    ->label(__('academic.semesters.col_end'))
                    ->date('d M Y'),
                IconColumn::make('is_active')
                    ->label(__('academic.semesters.col_active'))
                    ->boolean(),
            ])
            ->defaultSort('order', 'asc')
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['school_id'] = $this->getOwnerRecord()->school_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
