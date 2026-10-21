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
                    ->label('Nama Lengkap Wali')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('relationship')
                    ->label('Hubungan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color('primary'),
                TextColumn::make('phone')
                    ->label('No. Telepon / WA')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('persons_count')
                    ->label('Siswa Terhubung')
                    ->counts('persons')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('relationship')
                    ->options([
                        'ayah' => 'Ayah',
                        'ibu' => 'Ibu',
                        'wali' => 'Wali',
                        'kakak' => 'Kakak / Saudara',
                    ])
                    ->label('Filter Hubungan'),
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
