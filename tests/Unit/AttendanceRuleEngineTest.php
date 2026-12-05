<?php

use App\Domain\Attendance\Models\AttendanceDay;
use App\Domain\Attendance\Models\Schedule;
use App\Domain\Attendance\Services\AttendanceRuleEngine;
use App\Domain\Roster\Models\Person;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->engine = new AttendanceRuleEngine;
    $this->person = new Person(['id' => 10, 'name' => 'Fatih']);
    $this->schedule = new Schedule([
        'checkin_start' => '06:00:00',
        'checkin_cutoff' => '07:00:00',
        'checkin_end' => '08:00:00',
        'checkout_start' => '14:00:00',
        'checkout_end' => '17:00:00',
    ]);
});

test('rule engine classifies on-time checkin before cutoff as present with zero late minutes', function () {
    $time = CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta');

    $result = $this->engine->evaluate($this->person, $time, $this->schedule, null);

    expect($result->type)->toBe('check_in')
        ->and($result->dayStatus)->toBe('present')
        ->and($result->lateMinutes)->toBe(0)
        ->and($result->isAccepted)->toBeTrue();
});

test('rule engine classifies checkin after cutoff as late with accurate late minutes', function () {
    $time = CarbonImmutable::parse('2026-10-21 07:18:00', 'Asia/Jakarta');

    $result = $this->engine->evaluate($this->person, $time, $this->schedule, null);

    expect($result->type)->toBe('check_in')
        ->and($result->dayStatus)->toBe('late')
        ->and($result->lateMinutes)->toBe(18)
        ->and($result->isAccepted)->toBeTrue();
});

test('rule engine classifies second tap as checkout and calculates early departure if leaving before checkout start', function () {
    $inTime = CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta');
    $outTime = CarbonImmutable::parse('2026-10-21 13:40:00', 'Asia/Jakarta');

    $day = new AttendanceDay([
        'person_id' => 10,
        'date' => '2026-10-21',
        'status' => 'present',
        'in_time' => $inTime,
    ]);

    $result = $this->engine->evaluate($this->person, $outTime, $this->schedule, $day);

    expect($result->type)->toBe('check_out')
        ->and($result->dayStatus)->toBe('present')
        ->and($result->earlyDepartureMinutes)->toBe(20)
        ->and($result->isAccepted)->toBeTrue();
});

test('rule engine debounces duplicate taps within threshold interval', function () {
    $inTime = CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta');
    $secondTap = CarbonImmutable::parse('2026-10-21 06:45:25', 'Asia/Jakarta'); // 25s later

    $day = new AttendanceDay([
        'person_id' => 10,
        'date' => '2026-10-21',
        'status' => 'present',
        'in_time' => $inTime,
    ]);

    $result = $this->engine->evaluate($this->person, $secondTap, $this->schedule, $day, 60);

    expect($result->type)->toBe('duplicate')
        ->and($result->isAccepted)->toBeFalse()
        ->and($result->rejectReason)->toContain('debounced');
});

test('rule engine rejects scan when no schedule exists for that date', function () {
    $time = CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta');

    $result = $this->engine->evaluate($this->person, $time, null, null);

    expect($result->type)->toBe('rejected')
        ->and($result->isAccepted)->toBeFalse()
        ->and($result->rejectReason)->toBe('outside_schedule');
});

test('rule engine treats second checkout tap after out_time is already set as duplicate without overwriting', function () {
    $inTime = CarbonImmutable::parse('2026-10-21 06:45:00', 'Asia/Jakarta');
    $outTime = CarbonImmutable::parse('2026-10-21 15:00:00', 'Asia/Jakarta');
    $secondOutTap = CarbonImmutable::parse('2026-10-21 15:10:00', 'Asia/Jakarta'); // 10m later (> debounce)

    $day = new AttendanceDay([
        'person_id' => 10,
        'date' => '2026-10-21',
        'status' => 'present',
        'in_time' => $inTime,
        'out_time' => $outTime,
    ]);

    $result = $this->engine->evaluate($this->person, $secondOutTap, $this->schedule, $day, 60);

    expect($result->type)->toBe('duplicate')
        ->and($result->isAccepted)->toBeFalse()
        ->and($result->rejectReason)->toContain('already recorded');
});
