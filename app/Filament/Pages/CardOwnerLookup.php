<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\HashRfidUidService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class CardOwnerLookup extends Page implements HasForms
{
    use InteractsWithForms;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Pencarian Pemilik Kartu';

    protected string $view = 'filament.pages.card-owner-lookup';

    public ?array $data = [];

    public ?array $lookupResult = null;

    public function getSubheading(): ?string
    {
        return 'Tempelkan kartu RFID pada alat pembaca untuk mengetahui pemilik dan status kartu secara cepat.';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->can('identifier.lookup_owner'));
    }

    public static function getNavigationLabel(): string
    {
        return 'Pencarian Pemilik Kartu';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Cari Pemilik Kartu')
                    ->description('Tempelkan kartu fisik pada pembaca USB atau ketikkan UID untuk memeriksa data kepemilikan.')
                    ->icon('heroicon-o-credit-card')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('scan_input')
                                    ->label('Scan Kartu RFID / UID')
                                    ->placeholder('Tempelkan kartu atau ketik UID di sini...')
                                    ->prefixIcon('heroicon-o-credit-card')
                                    ->autofocus()
                                    ->required()
                                    ->columnSpan([
                                        'default' => 3,
                                        'sm' => 2,
                                    ])
                                    ->helperText('Arahkan kursor ke kolom ini saat menempelkan kartu pada alat RFID reader USB.'),
                            ]),
                    ]),
            ]);
    }

    public function lookup(HashRfidUidService $hashService, AuditLogger $auditLogger): void
    {
        $state = $this->form->getState();
        $rawUid = trim($state['scan_input'] ?? '');
        $this->lookupResult = null;

        if (empty($rawUid)) {
            Notification::make()->title('Silakan tempelkan kartu pada scanner')->warning()->send();

            return;
        }

        // Rate-limited lookup (max 20 lookups per minute per user, CRD-R10)
        $userId = Auth::id() ?? 0;
        $rateLimitKey = "card-lookup:{$userId}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 20)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            Notification::make()
                ->title('Terlalu Banyak Pencarian')
                ->body("Batas pencarian tercapai. Silakan coba lagi dalam {$seconds} detik.")
                ->danger()
                ->send();

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $schoolId = app(CurrentSchool::class)->get();
        $hashData = $hashService->hash($rawUid);

        $identifier = Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('credential_hash', $hashData['hash'])
            ->with(['person.classGroup'])
            ->latest('id')
            ->first();

        // Audit log the sensitive lookup (CRD-R10)
        $auditLogger->log('card.lookup', $identifier, null, [
            'raw_preview' => $hashData['preview'],
            'found' => $identifier !== null,
            'owner_id' => $identifier?->person_id,
        ], $schoolId);

        if (! $identifier) {
            $this->lookupResult = [
                'found' => false,
                'preview' => $hashData['preview'],
                'message' => 'Kartu belum terdaftar dalam sistem sekolah ini.',
            ];

            return;
        }

        $person = $identifier->person;
        $statusEnum = IdentifierStatus::tryFrom($identifier->status);

        $this->lookupResult = [
            'found' => true,
            'person_id' => $person?->id,
            'card_number' => $identifier->card_number ?? 'Tanpa Nomor Fisik',
            'status' => $identifier->status,
            'status_label' => $statusEnum?->label() ?? ucfirst($identifier->status),
            'status_color' => $statusEnum?->color() ?? 'gray',
            'preview' => $hashData['preview'],
            'assigned_at' => $identifier->assigned_at?->format('d M Y H:i') ?? '-',
            'owner_name' => $person ? $this->maskName($person->name) : 'Belum Ditugaskan',
            'full_name' => $person?->name,
            'identifier_number' => $person?->identifier_number ?? '-',
            'type' => $person ? ($person->type === 'student' ? 'Siswa' : 'Guru / Staf') : '-',
            'type_key' => $person?->type,
            'group' => $person?->classGroup?->name ?? ($person?->type === 'teacher' ? 'Tenaga Pendidik' : '-'),
            'registration_channel' => $identifier->registration_channel ? ucfirst($identifier->registration_channel) : 'Admin',
        ];

        $this->form->fill();
    }

    /**
     * Mask name for privacy (e.g. "Ahmad Fatih" -> "Ah*** Fa***").
     */
    protected function maskName(string $name): string
    {
        $parts = explode(' ', trim($name));
        $masked = [];

        foreach ($parts as $part) {
            $len = strlen($part);
            if ($len <= 2) {
                $masked[] = $part;
            } else {
                $masked[] = substr($part, 0, 2).str_repeat('*', max(1, $len - 2));
            }
        }

        return implode(' ', $masked);
    }
}
