<?php

declare(strict_types=1);

namespace App\Filament\Resources\CardReports;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Models\CardReport;
use App\Domain\Card\Services\CardService;
use App\Filament\Resources\CardReports\Pages\ListCardReports;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CardReportResource extends Resource
{
    protected static ?string $model = CardReport::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedExclamationCircle;

    protected static ?int $navigationSort = 6;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.block'));
    }

    public static function getModelLabel(): string
    {
        return 'Laporan Kartu Hilang';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Laporan Kartu Hilang';
    }

    public static function getNavigationLabel(): string
    {
        return 'Laporan Kartu Hilang';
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
                TextColumn::make('created_at')
                    ->label('Tanggal Lapor')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('identifier.person.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('identifier.card_number')
                    ->label('Nomor Kartu')
                    ->badge()
                    ->color('gray')
                    ->placeholder('Tanpa Label'),

                TextColumn::make('guardian.name')
                    ->label('Pelapor (Wali)')
                    ->searchable(),

                TextColumn::make('reason')
                    ->label('Alasan / Keterangan')
                    ->limit(45)
                    ->tooltip(fn (CardReport $record): ?string => $record->reason),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'danger',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'Perlu Tindakan (Open)',
                        'resolved' => 'Selesai (Resolved)',
                        default => $state,
                    }),

                TextColumn::make('resolver.name')
                    ->label('Petugas Penyelesai')
                    ->placeholder('-'),

                TextColumn::make('resolved_at')
                    ->label('Waktu Selesai')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'open' => 'Perlu Tindakan (Open)',
                        'resolved' => 'Selesai (Resolved)',
                    ]),
            ])
            ->recordActions([
                Action::make('reinstate')
                    ->label('Aktifkan Kembali & Selesaikan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Kembali Kartu Siswa')
                    ->modalDescription('Kartu akan diubah kembali menjadi berstatus aktif dan laporan akan ditandai selesai.')
                    ->visible(fn (CardReport $record): bool => $record->status === 'open' && ($record->identifier?->isSuspended() ?? false) && (auth()->user()?->can('identifier.reinstate') ?? true))
                    ->action(function (CardReport $record, CardService $cardService): void {
                        if ($record->identifier) {
                            $cardService->reinstate($record->identifier, CardChannel::Admin, auth()->user());
                        }

                        $record->update([
                            'status' => 'resolved',
                            'resolved_by' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Kartu Berhasil Diaktifkan Kembali & Laporan Diselesaikan')
                            ->success()
                            ->send();
                    }),

                Action::make('resolve')
                    ->label('Tandai Selesai')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Tandai Laporan Selesai')
                    ->modalDescription('Laporan ini akan ditandai selesai tanpa mengubah status kartu (misal: telah diganti dengan kartu baru).')
                    ->visible(fn (CardReport $record): bool => $record->status === 'open')
                    ->action(function (CardReport $record): void {
                        $record->update([
                            'status' => 'resolved',
                            'resolved_by' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Laporan Ditandai Selesai')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCardReports::route('/'),
        ];
    }
}
