<?php

namespace App\Filament\Resources\Guardians\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GuardiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('roster.guardians.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('relationship')
                    ->label(__('roster.guardians.col_relationship'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('roster.guardian_relationship.'.$state) !== 'roster.guardian_relationship.'.$state ? __('roster.guardian_relationship.'.$state) : ucfirst($state))
                    ->color('primary'),
                TextColumn::make('phone')
                    ->label(__('roster.guardians.col_phone'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('persons_count')
                    ->label(__('roster.guardians.col_linked_students'))
                    ->counts('persons')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('relationship')
                    ->options(fn (): array => __('roster.guardian_relationship'))
                    ->label(__('roster.guardians.filter_relationship')),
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
