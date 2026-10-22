<?php

namespace App\Filament\Resources\Announcements;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Communication\Jobs\SendAnnouncementJob;
use App\Domain\Communication\Models\Announcement;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.resources.announcement');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.announcements');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.announcements');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.resources.announcements');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul Pengumuman')
                    ->required()
                    ->maxLength(255),
                Textarea::make('content')
                    ->label('Isi Pesan / Pengumuman')
                    ->required()
                    ->rows(5),
                Select::make('target_type')
                    ->label('Target Penerima')
                    ->options([
                        'all' => 'Semua Wali Murid',
                        'grade' => 'Per Tingkat / Jenjang',
                        'class' => 'Per Rombel / Kelas',
                    ])
                    ->default('all')
                    ->required()
                    ->live(),
                Select::make('target_id')
                    ->label('Pilih Jenjang / Kelas')
                    ->visible(fn (Get $get): bool => in_array($get('target_type'), ['grade', 'class']))
                    ->options(function (Get $get): array {
                        if ($get('target_type') === 'grade') {
                            return Grade::pluck('name', 'id')->toArray();
                        }
                        if ($get('target_type') === 'class') {
                            return ClassGroup::pluck('name', 'id')->toArray();
                        }

                        return [];
                    }),
                DateTimePicker::make('scheduled_at')
                    ->label('Jadwalkan Pengiriman (Opsional)')
                    ->helperText('Kosongkan untuk menyimpan sebagai draft atau mengirim langsung'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('target_type')
                    ->label('Target')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'all' => 'Semua Siswa',
                        'grade' => 'Tingkat',
                        'class' => 'Kelas',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'sending' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('sent_count')
                    ->label('Terkirim')
                    ->formatStateUsing(fn (Announcement $record): string => "{$record->sent_count} / {$record->total_recipients}"),
                TextColumn::make('published_at')
                    ->label('Waktu Terbit')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum terbit'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'sending' => 'Sending',
                        'sent' => 'Sent',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                Action::make('sendNow')
                    ->label('Kirim Sekarang')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Announcement $record): bool => in_array($record->status, ['draft', 'scheduled']))
                    ->requiresConfirmation()
                    ->action(function (Announcement $record): void {
                        dispatch(new SendAnnouncementJob($record->id));
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAnnouncements::route('/'),
        ];
    }
}
