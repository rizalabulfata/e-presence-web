<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Attendance\Models\AttendanceEvent;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CardsReport extends Page
{
    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    protected static ?string $navigationLabel = 'Laporan Kartu RFID';

    protected static ?string $title = 'Laporan & Audit Kartu RFID';

    public function getSubheading(): ?string
    {
        return 'Pantau status kartu seluruh warga sekolah, histori penerbitan, riwayat penggantian, dan deteksi anomali gerbang.';
    }

    protected string $view = 'filament.pages.cards-report';

    protected static ?int $navigationSort = 8;

    public string $activeTab = 'no_cards';

    public string $exportLocale = 'id';

    // Filters for tab 1 (no_cards)
    public string $noCardsRole = 'all';

    // Filters for tab 2 (issued_period)
    public string $issuedFrom = '';

    public string $issuedTo = '';

    // Filters for tab 3 (replacements)
    public int $minReplacements = 1;

    public function mount(): void
    {
        $this->issuedFrom = now()->subDays(30)->toDateString();
        $this->issuedTo = now()->toDateString();
        $this->exportLocale = app()->getLocale() ?: 'id';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.assign'));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    /**
     * @return Collection<int, Person>
     */
    public function getPersonsWithoutCardsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = Person::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereDoesntHave('cards', fn ($q) => $q->where('status', IdentifierStatus::Active->value));

        if ($this->noCardsRole === 'student') {
            $query->where('type', 'student');
        } elseif ($this->noCardsRole === 'teacher') {
            $query->where('type', 'teacher');
        } elseif ($this->noCardsRole === 'staff') {
            $query->where('type', 'staff');
        }

        return $query->with('classGroup')
            ->orderBy('name')
            ->limit(200)
            ->get();
    }

    /**
     * @return Collection<int, Identifier>
     */
    public function getIssuedCardsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return Identifier::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('type', 'rfid_card')
            ->whereNotNull('assigned_at')
            ->whereDate('assigned_at', '>=', $this->issuedFrom ?: '2000-01-01')
            ->whereDate('assigned_at', '<=', $this->issuedTo ?: '2099-12-31')
            ->with(['person', 'assigner'])
            ->orderByDesc('assigned_at')
            ->limit(200)
            ->get();
    }

    /**
     * @return Collection<int, Person>
     */
    public function getReplacementsPerPersonProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return Person::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->withCount(['cards as replaced_count' => function ($q) {
                $q->whereIn('status', [IdentifierStatus::Replaced->value, IdentifierStatus::Blocked->value]);
            }])
            ->having('replaced_count', '>=', $this->minReplacements)
            ->with(['cards' => fn ($q) => $q->orderByDesc('created_at')])
            ->orderByDesc('replaced_count')
            ->limit(100)
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    public function getUnassignedScansProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
            ->select([
                'credential_hash',
                DB::raw('count(*) as scan_count'),
                DB::raw('min(scanned_at) as first_seen_at'),
                DB::raw('max(scanned_at) as last_seen_at'),
                DB::raw('max(device_id) as device_id'),
            ])
            ->groupBy('credential_hash')
            ->orderByDesc('last_seen_at')
            ->limit(100)
            ->get();
    }

    /**
     * @return Collection<int, AttendanceEvent>
     */
    public function getBlockedAttemptsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return AttendanceEvent::withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->whereIn('reject_reason', ['card_blocked', 'card_suspended'])
            ->with(['person', 'device'])
            ->orderByDesc('scanned_at')
            ->limit(100)
            ->get();
    }

    public function exportCsv(?string $locale = null): StreamedResponse
    {
        $schoolId = app(CurrentSchool::class)->get();
        $tab = $this->activeTab;
        $loc = in_array($locale, ['id', 'en'], true) ? $locale : ($this->exportLocale ?: app()->getLocale() ?: 'id');
        $filename = "cards-report-{$tab}-{$loc}-".now()->format('YmdHis').'.csv';

        return response()->streamDownload(function () use ($tab, $schoolId, $loc) {
            $handle = fopen('php://output', 'w');

            if ($tab === 'no_cards') {
                fputcsv($handle, [
                    __('card.exports.full_name', [], $loc),
                    __('card.exports.identifier_number', [], $loc),
                    __('card.exports.person_type', [], $loc),
                    __('card.exports.class', [], $loc),
                    __('card.exports.person_status', [], $loc),
                ]);

                $persons = Person::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where('status', 'active')
                    ->whereDoesntHave('cards', fn ($q) => $q->where('status', IdentifierStatus::Active->value))
                    ->with('classGroup')
                    ->orderBy('name')
                    ->get();

                foreach ($persons as $p) {
                    $typeLabel = \Illuminate\Support\Facades\Lang::has('roster.type.'.$p->type, $loc)
                        ? __('roster.type.'.$p->type, [], $loc)
                        : $p->type;
                    $statusLabel = \Illuminate\Support\Facades\Lang::has('roster.status.'.$p->status, $loc)
                        ? __('roster.status.'.$p->status, [], $loc)
                        : $p->status;

                    fputcsv($handle, [
                        $p->name,
                        $p->identifier_number ?? '-',
                        $typeLabel,
                        $p->classGroup?->name ?? '-',
                        $statusLabel,
                    ]);
                }
            } elseif ($tab === 'issued_period') {
                fputcsv($handle, [
                    __('card.exports.card_number', [], $loc),
                    __('card.exports.card_owner', [], $loc),
                    __('card.exports.person_type', [], $loc),
                    __('card.exports.issued_date', [], $loc),
                    __('card.exports.issued_by', [], $loc),
                    __('card.exports.registration_channel', [], $loc),
                    __('card.exports.card_status', [], $loc),
                ]);

                $cards = Identifier::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->where('type', 'rfid_card')
                    ->whereNotNull('assigned_at')
                    ->whereDate('assigned_at', '>=', $this->issuedFrom ?: '2000-01-01')
                    ->whereDate('assigned_at', '<=', $this->issuedTo ?: '2099-12-31')
                    ->with(['person', 'assigner'])
                    ->orderByDesc('assigned_at')
                    ->get();

                foreach ($cards as $c) {
                    $typeLabel = $c->person
                        ? (\Illuminate\Support\Facades\Lang::has('roster.type.'.$c->person->type, $loc)
                            ? __('roster.type.'.$c->person->type, [], $loc)
                            : $c->person->type)
                        : '-';
                    $statusLabel = \Illuminate\Support\Facades\Lang::has('card.status.'.$c->status, $loc)
                        ? __('card.status.'.$c->status, [], $loc)
                        : $c->status;
                    $channelLabel = \Illuminate\Support\Facades\Lang::has('card.channel.'.$c->registration_channel, $loc)
                        ? __('card.channel.'.$c->registration_channel, [], $loc)
                        : ($c->registration_channel ?? '-');
                    $dateStr = $c->assigned_at ? $c->assigned_at->locale($loc)->translatedFormat('d M Y H:i') : '-';

                    fputcsv($handle, [
                        $c->card_number ?? '-',
                        $c->person?->name ?? __('card.exports.unassigned_owner', [], $loc),
                        $typeLabel,
                        $dateStr,
                        $c->assigner?->name ?? '-',
                        $channelLabel,
                        $statusLabel,
                    ]);
                }
            } elseif ($tab === 'replacements') {
                fputcsv($handle, [
                    __('card.exports.full_name', [], $loc),
                    __('card.exports.identifier_number', [], $loc),
                    __('card.exports.person_type', [], $loc),
                    __('card.exports.replaced_blocked_total', [], $loc),
                    __('card.exports.active_card', [], $loc),
                ]);

                $persons = Person::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->withCount(['cards as replaced_count' => function ($q) {
                        $q->whereIn('status', [IdentifierStatus::Replaced->value, IdentifierStatus::Blocked->value]);
                    }])
                    ->having('replaced_count', '>=', $this->minReplacements)
                    ->with(['cards' => fn ($q) => $q->orderByDesc('created_at')])
                    ->orderByDesc('replaced_count')
                    ->get();

                foreach ($persons as $p) {
                    $active = $p->cards->firstWhere('status', IdentifierStatus::Active->value);
                    $typeLabel = \Illuminate\Support\Facades\Lang::has('roster.type.'.$p->type, $loc)
                        ? __('roster.type.'.$p->type, [], $loc)
                        : $p->type;

                    fputcsv($handle, [
                        $p->name,
                        $p->identifier_number ?? '-',
                        $typeLabel,
                        $p->replaced_count,
                        $active ? ($active->card_number ?? 'Ada') : __('card.exports.none', [], $loc),
                    ]);
                }
            } elseif ($tab === 'unknown_scans') {
                fputcsv($handle, [
                    __('card.exports.credential_hash', [], $loc),
                    __('card.exports.scan_count', [], $loc),
                    __('card.exports.first_seen', [], $loc),
                    __('card.exports.last_seen', [], $loc),
                    __('card.exports.last_device_id', [], $loc),
                ]);

                $scans = AttendanceEvent::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->whereIn('reject_reason', ['unrecognized_credential', 'card_unassigned'])
                    ->select([
                        'credential_hash',
                        DB::raw('count(*) as scan_count'),
                        DB::raw('min(scanned_at) as first_seen_at'),
                        DB::raw('max(scanned_at) as last_seen_at'),
                        DB::raw('max(device_id) as device_id'),
                    ])
                    ->groupBy('credential_hash')
                    ->orderByDesc('last_seen_at')
                    ->get();

                foreach ($scans as $s) {
                    $firstSeen = $s->first_seen_at ? Carbon::parse($s->first_seen_at)->locale($loc)->translatedFormat('d M Y H:i') : '-';
                    $lastSeen = $s->last_seen_at ? Carbon::parse($s->last_seen_at)->locale($loc)->translatedFormat('d M Y H:i') : '-';

                    fputcsv($handle, [
                        $s->credential_hash,
                        $s->scan_count,
                        $firstSeen,
                        $lastSeen,
                        $s->device_id,
                    ]);
                }
            } elseif ($tab === 'blocked_attempts') {
                fputcsv($handle, [
                    __('card.exports.scan_time', [], $loc),
                    __('card.exports.owner_or_name', [], $loc),
                    __('card.exports.reject_reason', [], $loc),
                    __('card.exports.device', [], $loc),
                    __('card.exports.hash_preview', [], $loc),
                ]);

                $attempts = AttendanceEvent::withoutSchoolScope()
                    ->where('school_id', $schoolId)
                    ->whereIn('reject_reason', ['card_blocked', 'card_suspended'])
                    ->with(['person', 'device'])
                    ->orderByDesc('scanned_at')
                    ->get();

                foreach ($attempts as $a) {
                    $scanTime = $a->scanned_at ? $a->scanned_at->locale($loc)->translatedFormat('d M Y H:i:s') : '-';
                    $reasonLabel = Lang::has('attendance.status.'.$a->reject_reason, $loc)
                        ? __('attendance.status.'.$a->reject_reason, [], $loc)
                        : $a->reject_reason;

                    fputcsv($handle, [
                        $scanTime,
                        $a->person?->name ?? __('card.exports.unlinked', [], $loc),
                        $reasonLabel,
                        $a->device?->name ?? $a->device_id ?? '-',
                        substr($a->credential_hash ?? '', 0, 16).'...',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
