<?php

namespace App\Filament\Resources\Schools;

use App\Domain\Tenancy\Models\School;
use App\Filament\Resources\Schools\Pages\ManageSchools;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.platform');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.schools.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.schools.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.schools.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('admin.schools.name'))
                    ->placeholder(__('admin.schools.name_placeholder'))
                    ->required()
                    ->maxLength(150),
                TextInput::make('code')
                    ->label(__('admin.schools.code'))
                    ->placeholder(__('admin.schools.code_placeholder'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->whereNull('deleted_at')),
                Select::make('timezone')
                    ->label(__('admin.schools.timezone'))
                    ->options([
                        'Asia/Jakarta' => __('admin.schools.tz_wib'),
                        'Asia/Makassar' => __('admin.schools.tz_wita'),
                        'Asia/Jayapura' => __('admin.schools.tz_wit'),
                    ])
                    ->default('Asia/Jakarta')
                    ->required(),
                Select::make('locale')
                    ->label(__('admin.schools.default_locale'))
                    ->options([
                        'id' => __('admin.schools.locale_id_opt'),
                        'en' => __('admin.schools.locale_en_opt'),
                    ])
                    ->default('id')
                    ->required(),
                Toggle::make('is_active')
                    ->label(__('admin.schools.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admin.schools.col_code'))
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admin.schools.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('timezone')
                    ->label(__('admin.schools.col_timezone'))
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label(__('admin.schools.is_active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('admin.schools.col_created'))
                    ->dateTime('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchools::route('/'),
        ];
    }
}
