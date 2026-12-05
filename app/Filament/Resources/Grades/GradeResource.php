<?php

namespace App\Filament\Resources\Grades;

use App\Domain\Academic\Models\Grade;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.resources.grade');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.grades');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.grades');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.academic');
    }

    public static function form(Schema $schema): Schema
    {
        $schoolId = app(CurrentSchool::class)->get();

        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('academic.grades.name'))
                    ->placeholder(__('academic.grades.name_placeholder'))
                    ->required()
                    ->maxLength(50),
                TextInput::make('level')
                    ->label(__('academic.grades.level_numeric'))
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(20)
                    ->unique(
                        table: Grade::class,
                        column: 'level',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', $schoolId)->whereNull('deleted_at')
                    )
                    ->validationMessages([
                        'unique' => __('academic.grades.unique_level'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('level')
                    ->label(__('academic.grades.level_col'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.grades.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('class_groups_count')
                    ->label(__('academic.grades.classes_count'))
                    ->counts('classGroups'),
            ])
            ->defaultSort('level', 'asc')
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

    public static function getPages(): array
    {
        return [
            'index' => ManageGrades::route('/'),
        ];
    }
}
