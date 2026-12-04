<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Exceptions\DuplicateCardException;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class RapidEnrolment extends Page
{
    use HasPageShield;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBolt;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public static function getNavigationLabel(): string
    {
        return __('card.rapid.nav');
    }

    public function getTitle(): string
    {
        return __('card.rapid.title');
    }

    public function getSubheading(): ?string
    {
        return __('card.rapid.subheading');
    }

    protected string $view = 'filament.pages.rapid-enrolment';

    protected static ?int $navigationSort = 3;

    public ?int $selectedClassGroupId = null;

    public string $targetType = 'student'; // 'student' or 'staff'

    public string $scanInput = '';

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $schoolId = app(CurrentSchool::class)->get();
        if ($schoolId) {
            $firstClass = ClassGroup::where('school_id', $schoolId)->orderBy('name')->first();
            $this->selectedClassGroupId = $firstClass?->id;
        }
    }

    public function getClassGroupsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        return ClassGroup::where('school_id', $schoolId)->orderBy('name')->get();
    }

    public function getPendingPersonsProperty(): Collection
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = Person::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereDoesntHave('cards', fn ($q) => $q->where('status', 'active'));

        if ($this->targetType === 'student') {
            $query->where('type', 'student');
            if ($this->selectedClassGroupId) {
                $query->where('class_group_id', $this->selectedClassGroupId);
            }
        } else {
            $query->whereIn('type', ['teacher', 'staff']);
        }

        return $query->orderBy('name')->get();
    }

    public function getTotalTargetCountProperty(): int
    {
        $schoolId = app(CurrentSchool::class)->get();

        $query = Person::where('school_id', $schoolId)->where('status', 'active');

        if ($this->targetType === 'student') {
            $query->where('type', 'student');
            if ($this->selectedClassGroupId) {
                $query->where('class_group_id', $this->selectedClassGroupId);
            }
        } else {
            $query->whereIn('type', ['teacher', 'staff']);
        }

        return $query->count();
    }

    public function getActiveCardCountProperty(): int
    {
        $total = $this->totalTargetCount;
        $pending = $this->pendingPersons->count();

        return max(0, $total - $pending);
    }

    public function getProgressPercentProperty(): int
    {
        $total = $this->totalTargetCount;
        if ($total <= 0) {
            return 100;
        }

        return (int) round(($this->activeCardCount / $total) * 100);
    }

    public function assignCurrent(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $rawUid = trim($this->scanInput);
        $this->scanInput = '';

        if (empty($rawUid)) {
            $this->errorMessage = __('card.rapid.err_empty');

            return;
        }

        $person = $this->pendingPersons->first();

        if (! $person) {
            $this->errorMessage = __('card.rapid.err_all_assigned');

            return;
        }

        try {
            $cardService = app(CardService::class);
            $identifier = $cardService->assign(
                $person,
                $rawUid,
                null,
                CardChannel::Rapid,
                auth()->user()
            );

            $this->successMessage = __('card.rapid.success_message', [
                'name' => $person->name,
                'id' => $identifier->id,
            ]);

            Notification::make()
                ->title(__('card.rapid.notif_success_title'))
                ->body(__('card.rapid.notif_success_body', ['name' => $person->name]))
                ->success()
                ->send();
        } catch (DuplicateCardException $e) {
            $canLookup = auth()->user()?->can('identifier.lookup_owner') ?? false;
            $this->errorMessage = $canLookup
                ? $e->getMessage()
                : __('card.rapid.err_duplicate_fallback');

            Notification::make()
                ->title(__('card.rapid.notif_duplicate_title'))
                ->body($this->errorMessage)
                ->danger()
                ->send();
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();

            Notification::make()
                ->title(__('card.rapid.notif_failed_title'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
