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
use UnitEnum;

class BiometricConsentResource extends Resource
{
    protected static ?string $model = BiometricConsent::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static UnitEnum|string|null $navigationGroup = 'Data Personil';

    protected static ?string $navigationLabel = 'Persetujuan Biometrik';

    protected static ?string $modelLabel = 'Persetujuan Biometrik';

    protected static ?string $pluralModelLabel = 'Persetujuan Biometrik';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('person_id')
                    ->label('Siswa / Personil')
                    ->options(fn () => Person::query()->where('status', 'active')->orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Select::make('guardian_id')
                    ->label('Wali Murid (Opsional)')
                    ->options(fn () => Guardian::query()->orderBy('name')->pluck('name', 'id'))
                    ->nullable()
                    ->searchable(),
                Select::make('scope')
                    ->label('Cakupan Izin')
                    ->options([
                        'all' => 'Semua Biometrik (Sidik Jari & Wajah)',
                        'fingerprint' => 'Hanya Sidik Jari',
                        'face' => 'Hanya Pengenalan Wajah',
                    ])
                    ->default('all')
                    ->required(),
                Select::make('status')
                    ->label('Status Persetujuan')
                    ->options([
                        'granted' => 'Disetujui (Granted)',
                        'revoked' => 'Dicabut (Revoked)',
                    ])
                    ->default('granted')
                    ->required(),
                FileUpload::make('evidence_path')
                    ->label('Berkas Surat Persetujuan Bertanda Tangan')
                    ->directory('biometric-consents')
                    ->nullable(),
                Textarea::make('revoked_reason')
                    ->label('Alasan Pencabutan (bila dicabut)')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('person.name')
                    ->label('Nama Siswa / Personil')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('person.type')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'student' => 'Siswa',
                        'teacher' => 'Guru',
                        'staff' => 'Staf',
                        default => $state,
                    })
                    ->color('gray'),
                TextColumn::make('guardian.name')
                    ->label('Wali Murid')
                    ->placeholder('Mandiri / Staf'),
                TextColumn::make('scope')
                    ->label('Cakupan')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'all' => 'Sidik Jari & Wajah',
                        'fingerprint' => 'Sidik Jari',
                        'face' => 'Wajah',
                        default => $state,
                    })
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'granted' => 'success',
                        'revoked' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'granted' => 'Aktif (Disetujui)',
                        'revoked' => 'Dicabut',
                        default => $state,
                    }),
                IconColumn::make('evidence_path')
                    ->label('Surat Fisik')
                    ->boolean()
                    ->state(fn (BiometricConsent $record): bool => ! empty($record->evidence_path)),
                TextColumn::make('granted_at')
                    ->label('Tanggal Disetujui')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
                TextColumn::make('revoked_at')
                    ->label('Tanggal Dicabut')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'granted' => 'Aktif (Disetujui)',
                        'revoked' => 'Dicabut',
                    ]),
                SelectFilter::make('scope')
                    ->label('Filter Cakupan')
                    ->options([
                        'all' => 'Semua',
                        'fingerprint' => 'Sidik Jari',
                        'face' => 'Wajah',
                    ]),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Cabut Izin')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (BiometricConsent $record): bool => $record->isActive())
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('reason')
                            ->label('Alasan Pencabutan')
                            ->default('Permintaan wali murid / siswa')
                            ->required(),
                    ])
                    ->action(function (BiometricConsent $record, array $data, BiometricConsentService $service): void {
                        $service->revokeConsent($record->person, $record->guardian, $data['reason']);

                        Notification::make()
                            ->title('Izin Berhasil Dicabut')
                            ->body('Template biometrik siswa telah dihapus dari sistem.')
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
