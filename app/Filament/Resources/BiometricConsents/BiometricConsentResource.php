<?php

namespace App\Filament\Resources\BiometricConsents;

use App\Domain\Biometrics\Models\BiometricConsent;
use App\Domain\Biometrics\Services\BiometricConsentService;
use App\Domain\Roster\Models\Guardian;
use App\Domain\Roster\Models\Person;
use App\Filament\Resources\BiometricConsents\Pages\ManageBiometricConsents;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BiometricConsentResource extends Resource
{
    protected static ?string $model = BiometricConsent::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public static function getNavigationLabel(): string
    {
        return __('roster.biometrics.label');
    }

    public static function getModelLabel(): string
    {
        return __('roster.biometrics.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('roster.biometrics.label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('person_id')
                    ->label(__('roster.biometrics.person'))
                    ->options(fn () => Person::query()->where('status', 'active')->orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Select::make('guardian_id')
                    ->label(__('roster.biometrics.guardian_opt'))
                    ->options(fn () => Guardian::query()->orderBy('name')->pluck('name', 'id'))
                    ->nullable()
                    ->searchable(),
                Select::make('scope')
                    ->label(__('roster.biometrics.scope'))
                    ->options([
                        'all' => __('roster.biometrics.scope_all'),
                        'fingerprint' => __('roster.biometrics.scope_fingerprint'),
                        'face' => __('roster.biometrics.scope_face'),
                    ])
                    ->default('all')
                    ->required(),
                Select::make('status')
                    ->label(__('roster.biometrics.status'))
                    ->options([
                        'granted' => __('roster.biometrics.status_granted'),
                        'revoked' => __('roster.biometrics.status_revoked'),
                    ])
                    ->default('granted')
                    ->required(),
                FileUpload::make('evidence_path')
                    ->label(__('roster.biometrics.evidence'))
                    ->directory('biometric-consents')
                    ->nullable(),
                Textarea::make('revoked_reason')
                    ->label(__('roster.biometrics.revoked_reason'))
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('person.name')
                    ->label(__('roster.biometrics.col_person'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('person.type')
                    ->label(__('roster.biometrics.col_role'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('roster.type.'.$state) !== 'roster.type.'.$state ? __('roster.type.'.$state) : $state)
                    ->color('gray'),
                TextColumn::make('guardian.name')
                    ->label(__('roster.biometrics.col_guardian'))
                    ->placeholder(__('roster.biometrics.guardian_self')),
                TextColumn::make('scope')
                    ->label(__('roster.biometrics.col_scope'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'all' => __('roster.biometrics.scope_all_short'),
                        'fingerprint' => __('roster.biometrics.scope_fingerprint_short'),
                        'face' => __('roster.biometrics.scope_face_short'),
                        default => $state,
                    })
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('admin.common.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'granted' => 'success',
                        'revoked' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'granted' => __('roster.biometrics.status_active'),
                        'revoked' => __('roster.biometrics.status_revoked_short'),
                        default => $state,
                    }),
                IconColumn::make('evidence_path')
                    ->label(__('roster.biometrics.col_evidence'))
                    ->boolean()
                    ->state(fn (BiometricConsent $record): bool => ! empty($record->evidence_path)),
                TextColumn::make('granted_at')
                    ->label(__('roster.biometrics.col_granted_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
                TextColumn::make('revoked_at')
                    ->label(__('roster.biometrics.col_revoked_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('roster.biometrics.filter_status'))
                    ->options([
                        'granted' => __('roster.biometrics.status_active'),
                        'revoked' => __('roster.biometrics.status_revoked_short'),
                    ]),
                SelectFilter::make('scope')
                    ->label(__('roster.biometrics.filter_scope'))
                    ->options([
                        'all' => __('roster.biometrics.scope_filter_all'),
                        'fingerprint' => __('roster.biometrics.scope_fingerprint_short'),
                        'face' => __('roster.biometrics.scope_face_short'),
                    ]),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label(__('roster.biometrics.action_revoke'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (BiometricConsent $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('reason')
                            ->label(__('roster.biometrics.revoke_reason_label'))
                            ->default(fn (): string => __('roster.biometrics.revoke_reason_default'))
                            ->required(),
                    ])
                    ->action(function (BiometricConsent $record, array $data, BiometricConsentService $service): void {
                        $service->revokeConsent($record->person, $record->guardian, $data['reason']);

                        Notification::make()
                            ->title(__('roster.biometrics.notif_revoked_title'))
                            ->body(__('roster.biometrics.notif_revoked_body'))
                            ->warning()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBiometricConsents::route('/'),
        ];
    }
}
