<?php

namespace App\Filament\Resources\Subjects;

use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('admin.resources.subject');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.subjects');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.subjects');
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
                TextInput::make('code')
                    ->label('Kode Mapel')
                    ->placeholder('Contoh: MTK, IPA, BIN')
                    ->required()
                    ->maxLength(50)
                    ->unique(
                        table: Subject::class,
                        column: 'code',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('school_id', $schoolId)->whereNull('deleted_at')
                    )
                    ->validationMessages([
                        'unique' => 'Kode mata pelajaran ini sudah digunakan di sekolah Anda.',
                    ]),
                TextInput::make('unique_code')
                    ->label('Kode Unik / ID Scan')
                    ->placeholder('Contoh: abc-def-ghj')
                    ->helperText('Kode unik format abc-def-ghj untuk akses presensi /scan/{kode}. Dibuat otomatis jika dikosongkan.')
                    ->maxLength(30)
                    ->unique(
                        table: Subject::class,
                        column: 'unique_code',
                        ignoreRecord: true,
                    )
                    ->validationMessages([
                        'unique' => 'Kode unik ini sudah digunakan oleh mata pelajaran lain.',
                    ]),
                TextInput::make('name')
                    ->label('Nama Mata Pelajaran')
                    ->placeholder('Contoh: Matematika, Ilmu Pengetahuan Alam')
                    ->required()
                    ->maxLength(150),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('unique_code')
                    ->label('Kode Scan Mapel')
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Kode scan berhasil disalin!')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Mapel')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Status Aktif')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('open_scan')
                    ->label('Buka Scan Presensi')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (Subject $record): string => url("/scan/{$record->unique_code}"))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSubjects::route('/'),
        ];
    }
}
