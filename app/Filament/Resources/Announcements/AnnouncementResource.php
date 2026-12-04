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
                    ->label(__('announcement.fields.title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('content')
                    ->label(__('announcement.fields.content'))
                    ->required()
                    ->rows(5),
                Select::make('target_type')
                    ->label(__('announcement.fields.target_type'))
                    ->options([
                        'all' => __('announcement.fields.target_all'),
                        'grade' => __('announcement.fields.target_grade'),
                        'class' => __('announcement.fields.target_class'),
                    ])
                    ->default('all')
                    ->required()
                    ->live(),
                Select::make('target_id')
                    ->label(__('announcement.fields.target_id'))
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
                    ->label(__('announcement.fields.scheduled_at'))
                    ->helperText(__('announcement.fields.scheduled_help')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('announcement.columns.title'))
                    ->searchable()
                    ->limit(40),
                TextColumn::make('target_type')
                    ->label(__('announcement.columns.target'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'all' => __('announcement.columns.col_all'),
                        'grade' => __('announcement.columns.col_grade'),
                        'class' => __('announcement.columns.col_class'),
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->label(__('announcement.columns.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('announcement.status.'.$state) !== 'announcement.status.'.$state ? __('announcement.status.'.$state) : ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'sending' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('sent_count')
                    ->label(__('announcement.columns.sent_count'))
                    ->formatStateUsing(fn (Announcement $record): string => "{$record->sent_count} / {$record->total_recipients}"),
                TextColumn::make('published_at')
                    ->label(__('announcement.columns.published_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder(__('announcement.columns.not_published')),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(fn (): array => [
                        'draft' => __('announcement.status.draft'),
                        'sending' => __('announcement.status.sending'),
                        'sent' => __('announcement.status.sent'),
                        'cancelled' => __('announcement.status.cancelled'),
                    ]),
            ])
            ->recordActions([
                Action::make('sendNow')
                    ->label(__('announcement.actions.send_now'))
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
