<?php

namespace App\Filament\Resources\ClassGroups;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Authorization\Services\DataScope;
use App\Filament\Resources\ClassGroups\Pages\CreateClassGroup;
use App\Filament\Resources\ClassGroups\Pages\EditClassGroup;
use App\Filament\Resources\ClassGroups\Pages\ListClassGroups;
use App\Filament\Resources\ClassGroups\Schemas\ClassGroupForm;
use App\Filament\Resources\ClassGroups\Tables\ClassGroupsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClassGroupResource extends Resource
{
    protected static ?string $model = ClassGroup::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.resources.class_group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.class_groups');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.class_groups');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.academic');
    }

    public static function form(Schema $schema): Schema
    {
        return ClassGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassGroupsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return app(DataScope::class)
            ->scopeClassGroups(parent::getEloquentQuery());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassGroups::route('/'),
            'create' => CreateClassGroup::route('/create'),
            'edit' => EditClassGroup::route('/{record}/edit'),
        ];
    }
}
