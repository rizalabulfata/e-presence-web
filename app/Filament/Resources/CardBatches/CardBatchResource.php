<?php

declare(strict_types=1);

namespace App\Filament\Resources\CardBatches;

use App\Domain\Card\Models\CardBatch;
use App\Domain\Card\Services\CardService;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Resources\CardBatches\Pages\ListCardBatches;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CardBatchResource extends Resource
{
    protected static ?string $model = CardBatch::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return 'Stok Batch Kartu';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Stok Batch Kartu';
    }

    public static function getNavigationLabel(): string
    {
        return 'Stok Kartu (Batch Intake)';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Batch')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('quantity')
                    ->label('Jumlah Kartu')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('received_at')
                    ->label('Tanggal Terima')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('creator.name')
                    ->label('Penerima / Petugas')
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('Waktu Input')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('intake_batch')
                    ->label('Terima Stok Kartu Baru (Intake)')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->can('identifier.assign') ?? false)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Batch')
                            ->placeholder('cth. Stok Masuk TA 2026 Batch 1')
                            ->required()
                            ->maxLength(100),

                        Textarea::make('raw_uids')
                            ->label('Daftar UID Kartu (Satu per baris)')
                            ->placeholder("E004010203040501\nE004010203040502\nE004010203040503")
                            ->required()
                            ->rows(8)
                            ->helperText('Tempelkan kartu beruntun ke scanner USB atau paste UID satu per baris.'),
                    ])
                    ->action(function (array $data, CardService $cardService): void {
                        $schoolId = app(CurrentSchool::class)->get();
                        if (! $schoolId) {
                            Notification::make()->title('Konteks sekolah tidak ditemukan')->danger()->send();

                            return;
                        }

                        $lines = explode("\n", str_replace("\r", '', $data['raw_uids']));
                        $uids = array_values(array_filter(array_map('trim', $lines)));

                        if (empty($uids)) {
                            Notification::make()->title('Tidak ada UID yang valid')->warning()->send();

                            return;
                        }

                        $batch = $cardService->intakeBatch($schoolId, $data['name'], $uids, auth()->user());

                        Notification::make()
                            ->title('Stok Kartu Berhasil Ditambahkan')
                            ->body("Batch '{$batch->name}' dengan {$batch->quantity} kartu kosong berhasil dicatat dalam inventaris.")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCardBatches::route('/'),
        ];
    }
}
