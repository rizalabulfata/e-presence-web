<?php

namespace App\Filament\Resources\ClassGroups\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.classes.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('grade.name')
                    ->label(__('academic.classes.grade_col'))
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->label(__('academic.classes.academic_year'))
                    ->sortable(),
                TextColumn::make('homeroomTeacher.name')
                    ->label(__('academic.classes.homeroom_teacher'))
                    ->placeholder(__('academic.classes.unassigned_placeholder'))
                    ->searchable(),
                TextColumn::make('students_count')
                    ->label(__('academic.classes.students_count'))
                    ->counts('students')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                SelectFilter::make('grade_id')
                    ->relationship('grade', 'name')
                    ->label(__('academic.classes.filter_grade')),
                SelectFilter::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->label(__('academic.classes.filter_year')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
