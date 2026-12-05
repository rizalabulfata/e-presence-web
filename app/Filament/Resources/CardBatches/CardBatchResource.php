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
        return __('card.batch.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('card.batch.label');
    }

    public static function getNavigationLabel(): string
    {
        return __('card.batch.nav');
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
                    ->label(__('card.batch.col_name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('quantity')
                    ->label(__('card.batch.col_quantity'))
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('received_at')
                    ->label(__('card.batch.col_received_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('creator.name')
                    ->label(__('card.batch.col_creator'))
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label(__('card.batch.col_created_at'))
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('intake_batch')
                    ->label(__('card.batch.action_intake'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('primary')
                    ->visible(fn () => auth()->user()?->can('identifier.assign') ?? false)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('card.batch.col_name'))
                            ->placeholder(__('card.batch.name_placeholder'))
                            ->required()
                            ->maxLength(100),

                        Textarea::make('raw_uids')
                            ->label(__('card.batch.raw_uids_label'))
                            ->placeholder("E004010203040501\nE004010203040502\nE004010203040503")
                            ->required()
                            ->rows(8)
                            ->helperText(__('card.batch.raw_uids_help')),
                    ])
                    ->action(function (array $data, CardService $cardService): void {
                        $schoolId = app(CurrentSchool::class)->get();
                        if (! $schoolId) {
                            Notification::make()->title(__('card.batch.err_no_school'))->danger()->send();

                            return;
                        }

                        $lines = explode("\n", str_replace("\r", '', $data['raw_uids']));
                        $uids = array_values(array_filter(array_map('trim', $lines)));

                        if (empty($uids)) {
                            Notification::make()->title(__('card.batch.err_no_uids'))->warning()->send();

                            return;
                        }

                        $batch = $cardService->intakeBatch($schoolId, $data['name'], $uids, auth()->user());

                        Notification::make()
                            ->title(__('card.batch.notif_success_title'))
                            ->body(__('card.batch.notif_success_body', [
                                'name' => $batch->name,
                                'qty' => $batch->quantity,
                            ]))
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
