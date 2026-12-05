<?php

declare(strict_types=1);

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Exceptions\ActiveCardLimitExceededException;
use App\Domain\Card\Exceptions\DuplicateCardException;
use App\Domain\Card\Models\IdentifierStatusHistory;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Identifier;
use App\Domain\Roster\Models\Person;
use App\Domain\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('card-rules: duplicate active card is rejected, replace leaves exactly one active card, and history is preserved', function () {
    $school = School::create([
        'name' => 'SMP Negeri 5 Bandung',
        'code' => 'SMPN5BDG',
        'timezone' => 'Asia/Jakarta',
        'locale' => 'id',
        'is_active' => true,
    ]);

    $adminUser = User::create([
        'name' => 'Admin TU',
        'email' => 'admin@smpn5.sch.id',
        'password' => Hash::make('secret'),
        'school_id' => $school->id,
        'role' => 'attendance_admin',
        'is_active' => true,
    ]);

    $studentA = Person::create([
        'school_id' => $school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-001',
        'name' => 'Ahmad Fadhil',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $studentB = Person::create([
        'school_id' => $school->id,
        'type' => 'student',
        'identifier_number' => 'NIS-002',
        'name' => 'Budi Santoso',
        'gender' => 'male',
        'status' => 'active',
    ]);

    $cardService = app(CardService::class);

    // 1. Assign card 1 to student A
    $card1 = $cardService->assign(
        person: $studentA,
        rawUid: 'E0040150CAFE001',
        cardNumber: 'CRD-001',
        channel: CardChannel::Admin,
        actor: $adminUser
    );

    expect($card1->status)->toBe('active')
        ->and($card1->person_id)->toBe($studentA->id);

    // Verify history row created
    expect(IdentifierStatusHistory::where('identifier_id', $card1->id)->count())->toBe(1);

    // 2. Duplicate active card rejected (CRD-R2)
    // Attempting to assign card 1 to student B must throw DuplicateCardException
    expect(fn () => $cardService->assign(
        person: $studentB,
        rawUid: 'E0040150CAFE001',
        cardNumber: 'CRD-002',
        channel: CardChannel::Admin,
        actor: $adminUser
    ))->toThrow(DuplicateCardException::class);

    // 3. Limit 1 active card per person (CRD-R1)
    // Attempting to assign another card to student A without replacing must throw ActiveCardLimitExceededException
    expect(fn () => $cardService->assign(
        person: $studentA,
        rawUid: 'E0040150CAFE002',
        cardNumber: 'CRD-003',
        channel: CardChannel::Admin,
        actor: $adminUser
    ))->toThrow(ActiveCardLimitExceededException::class);

    // 4. Atomic replacement (CRD-R3)
    // Student A's card is replaced by card 2 due to lost card
    $card2 = $cardService->replace(
        oldIdentifier: $card1,
        newRawUid: 'E0040150CAFE002',
        reason: 'lost',
        newCardNumber: 'CRD-004',
        channel: CardChannel::Admin,
        actor: $adminUser
    );

    // Verification: card 1 becomes replaced, card 2 is active
    expect($card1->fresh()->status)->toBe('replaced')
        ->and($card2->status)->toBe('active');

    // Exactly ONE active card for student A
    $activeCardsA = Identifier::where('school_id', $school->id)
        ->where('person_id', $studentA->id)
        ->where('status', 'active')
        ->get();

    expect($activeCardsA)->toHaveCount(1)
        ->and($activeCardsA->first()->id)->toBe($card2->id);

    // Verify history rows
    $card1Histories = IdentifierStatusHistory::where('identifier_id', $card1->id)->get();
    expect($card1Histories)->toHaveCount(2) // 1 created, 1 replaced
        ->and($card1Histories->last()->to_status)->toBe('replaced')
        ->and($card1Histories->last()->reason)->toBe('lost')
        ->and($card1Histories->last()->actor_id)->toBe($adminUser->id);

    $card2Histories = IdentifierStatusHistory::where('identifier_id', $card2->id)->get();
    expect($card2Histories)->toHaveCount(1)
        ->and($card2Histories->first()->to_status)->toBe('active');
});
