<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Enums\IdentifierStatus;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoRetireGraduatedCardsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public ?int $schoolId = null) {}

    public function handle(CardService $cardService): int
    {
        $schoolsQuery = School::query();
        if ($this->schoolId) {
            $schoolsQuery->where('id', $this->schoolId);
        }

        $schools = $schoolsQuery->get();
        $totalRetired = 0;

        foreach ($schools as $school) {
            $graceDays = (int) ($school->settings['card_retire_grace_days'] ?? 0);
            $cutoffDate = now()->subDays($graceDays);

            // Persons who are graduated, resigned, inactive, or transferred
            $inactivePersons = Person::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereIn('status', ['inactive', 'graduated', 'transferred', 'resigned'])
                ->where('updated_at', '<=', $cutoffDate)
                ->with(['cards' => fn ($q) => $q->where('status', IdentifierStatus::Active->value)])
                ->get();

            foreach ($inactivePersons as $person) {
                foreach ($person->cards as $card) {
                    $reason = "Otomatis dipurnatugaskan sistem (Status orang: {$person->status}, masa tenggang: {$graceDays} hari)";
                    $cardService->retire($card, $reason, CardChannel::System, null);
                    $totalRetired++;
                }
            }
        }

        Log::info("AutoRetireGraduatedCardsJob finished. Retired {$totalRetired} cards.");

        return $totalRetired;
    }
}
