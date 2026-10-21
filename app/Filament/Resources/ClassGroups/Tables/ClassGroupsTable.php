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
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('grade.name')
                    ->label('Tingkat')
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('homeroomTeacher.name')
                    ->label('Wali Kelas')
                    ->placeholder('- Belum ditugaskan -')
                    ->searchable(),
                TextColumn::make('students_count')
                    ->label('Siswa')
                    ->counts('students')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                SelectFilter::make('grade_id')
                    ->relationship('grade', 'name')
                    ->label('Filter Tingkat'),
                SelectFilter::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->label('Filter Tahun Ajaran'),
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
