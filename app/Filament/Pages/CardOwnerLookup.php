<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Card\Services\HashRfidUidService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class CardOwnerLookup extends Page
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.card-owner-lookup';

    public string $scanInput = '';

    public ?array $lookupResult = null;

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

    public function lookup(HashRfidUidService $hashService, AuditLogger $auditLogger): void
    {
        $rawUid = trim($this->scanInput);
        $this->scanInput = '';
        $this->lookupResult = null;

        if (empty($rawUid)) {
            Notification::make()->title('Silakan tempelkan kartu pada scanner')->warning()->send();

            return;
        }

        // CRD-R10: Rate-limited lookup (max 20 lookups per minute per user)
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
                'message' => 'Kartu belum terdaftar dalam sistem.',
            ];

            return;
        }

        $person = $identifier->person;

        $this->lookupResult = [
            'found' => true,
            'card_number' => $identifier->card_number ?? 'Tanpa Nomor Fisik',
            'status' => $identifier->status,
            'status_label' => $identifier->isActive() ? 'Aktif' : ucfirst($identifier->status),
            'preview' => $hashData['preview'],
            'assigned_at' => $identifier->assigned_at?->format('d M Y H:i'),
            'owner_name' => $person ? $this->maskName($person->name) : 'Belum Ditugaskan',
            'identifier_number' => $person?->identifier_number ?? '-',
            'type' => $person ? ($person->type === 'student' ? 'Siswa' : 'Guru / Staf') : '-',
            'group' => $person?->classGroup?->name ?? ($person?->type === 'teacher' ? 'Tenaga Pendidik' : '-'),
        ];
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
