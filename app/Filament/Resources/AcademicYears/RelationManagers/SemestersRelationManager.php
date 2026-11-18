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
use Illuminate\Validation\Rules\Unique;

class SemestersRelationManager extends RelationManager
{
    protected static string $relationship = 'semesters';

    protected static ?string $title = 'Semester';

    public function form(Schema $schema): Schema
    {
        $academicYear = $this->getOwnerRecord();

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Semester')
                    ->placeholder('Semester Ganjil / Genap')
                    ->required()
                    ->maxLength(50),
                TextInput::make('order')
                    ->label('Urutan')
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
                        'unique' => 'Urutan semester ini sudah digunakan pada tahun ajaran ini.',
                    ]),
                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required()
                    ->minDate(fn () => $academicYear->start_date)
                    ->maxDate(fn () => $academicYear->end_date)
                    ->live(),
                DatePicker::make('end_date')
                    ->label('Tanggal Selesai')
                    ->required()
                    ->default(fn () => $academicYear->end_date)
                    ->minDate(fn (callable $get) => $get('start_date') ?: $academicYear->start_date)
                    ->maxDate(fn () => $academicYear->end_date)
                    ->afterOrEqual('start_date')
                    ->validationMessages([
                        'after_or_equal' => 'Tanggal selesai semester harus sama atau setelah tanggal mulai.',
                        'before_or_equal' => 'Tanggal selesai semester tidak boleh melebihi tanggal selesai tahun ajaran.',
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
                                    $fail("Rentang tanggal semester harus berada di dalam rentang tahun ajaran ({$academicYear->start_date->format('d/m/Y')} s/d {$academicYear->end_date->format('d/m/Y')}).");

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
                                $fail("Rentang tanggal bertabrakan dengan semester '{$overlap->name}' ({$overlap->start_date->format('d/m/Y')} - {$overlap->end_date->format('d/m/Y')}).");
                            }
                        },
                    ])
                    ->live(),
                Toggle::make('is_active')
                    ->label('Semester Aktif')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('order')
                    ->label('Urutan')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Semester')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y'),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d M Y'),
                IconColumn::make('is_active')
                    ->label('Aktif')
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
