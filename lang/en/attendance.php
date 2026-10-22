<?php

declare(strict_types=1);

return [
    'present' => 'Present',
    'late' => 'Late',
    'sick' => 'Sick',
    'excused' => 'Excused',
    'absent' => 'Absent',
    'tap_card' => 'Please Tap Your Card',
    'card_recognized' => 'Card Recognized',
    'unrecognized_card' => 'Unregistered Card',
    'already_checked_in' => 'Already Checked In',
    'checkout_successful' => 'Check-out Recorded Successfully',
    'offline_mode' => 'Offline Mode - Data Saved Locally',
    'status' => [
        'present' => 'Present on Time',
        'late' => 'Late',
        'excused' => 'Excused',
        'sick' => 'Sick',
        'absent' => 'Absent (Unexcused)',
    ],
    'reject_reasons' => [
        'unrecognized_credential' => 'Card is not registered in the system.',
        'card_suspended' => 'Card is temporarily suspended.',
        'card_blocked' => 'Card is permanently blocked.',
        'card_inactive' => 'Card is no longer active.',
        'card_unassigned' => 'Card is not assigned to any user.',
        'outside_schedule' => 'Outside active attendance schedule.',
        'person_not_found' => 'User record not found.',
        'person_inactive' => 'User status is inactive.',
        'debounced' => 'Duplicate tap within short interval ignored.',
    ],
];
