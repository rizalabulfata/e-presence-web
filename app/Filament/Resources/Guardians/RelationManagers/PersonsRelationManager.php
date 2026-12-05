<?php

namespace App\Filament\Resources\Guardians\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PersonsRelationManager extends RelationManager
{
    protected static string $relationship = 'persons';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('roster.guardians.rel_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('is_primary')
                    ->label(__('roster.guardians.rel_is_primary'))
                    ->default(true)
                    ->helperText(__('roster.guardians.rel_is_primary_help')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('identifier_number')
                    ->label(__('roster.guardians.rel_col_id'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('roster.guardians.rel_col_student'))
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('classGroup.name')
                    ->label(__('roster.guardians.rel_col_class'))
                    ->badge()
                    ->color('primary'),
                IconColumn::make('is_primary')
                    ->label(__('roster.guardians.rel_is_primary_short'))
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_primary')
                            ->label(__('roster.guardians.rel_is_primary_short'))
                            ->default(true),
                    ]),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
