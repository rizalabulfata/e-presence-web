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
use UnitEnum;

class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static UnitEnum|string|null $navigationGroup = 'Sistem & Multi-Sekolah';

    protected static ?string $navigationLabel = 'Manajemen Sekolah';

    protected static ?string $modelLabel = 'Sekolah';

    protected static ?string $pluralModelLabel = 'Daftar Sekolah';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Sekolah')
                    ->placeholder('Contoh: SMA Negeri 1 Surabaya')
                    ->required()
                    ->maxLength(150),
                TextInput::make('code')
                    ->label('Kode Sekolah')
                    ->placeholder('Contoh: SMAN1SBY')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                Select::make('timezone')
                    ->label('Zona Waktu')
                    ->options([
                        'Asia/Jakarta' => 'WIB (Asia/Jakarta - UTC+7)',
                        'Asia/Makassar' => 'WITA (Asia/Makassar - UTC+8)',
                        'Asia/Jayapura' => 'WIT (Asia/Jayapura - UTC+9)',
                    ])
                    ->default('Asia/Jakarta')
                    ->required(),
                Select::make('locale')
                    ->label('Bahasa Default')
                    ->options([
                        'id' => 'Bahasa Indonesia (ID)',
                        'en' => 'English (EN)',
                    ])
                    ->default('id')
                    ->required(),
                Toggle::make('is_active')
                    ->label('Status Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Sekolah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('timezone')
                    ->label('Timezone')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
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
