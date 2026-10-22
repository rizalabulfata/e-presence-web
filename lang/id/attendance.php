<?php

declare(strict_types=1);

return [
    'present' => 'Hadir',
    'late' => 'Terlambat',
    'sick' => 'Sakit',
    'excused' => 'Izin',
    'absent' => 'Alfa / Tanpa Keterangan',
    'tap_card' => 'Silakan Tempelkan Kartu Siswa',
    'card_recognized' => 'Kartu Teridentifikasi',
    'unrecognized_card' => 'Kartu Belum Terdaftar',
    'already_checked_in' => 'Sudah Melakukan Presensi Masuk',
    'checkout_successful' => 'Presensi Pulang Berhasil',
    'offline_mode' => 'Mode Offline - Data Tersimpan di Perangkat',
    'status' => [
        'present' => 'Hadir Tepat Waktu',
        'late' => 'Terlambat',
        'excused' => 'Izin',
        'sick' => 'Sakit',
        'absent' => 'Tanpa Keterangan (Alfa)',
    ],
    'reject_reasons' => [
        'unrecognized_credential' => 'Kartu belum terdaftar dalam sistem.',
        'card_suspended' => 'Kartu ditangguhkan sementara.',
        'card_blocked' => 'Kartu diblokir permanen.',
        'card_inactive' => 'Kartu sudah tidak aktif.',
        'card_unassigned' => 'Kartu belum ditugaskan kepada pengguna.',
        'outside_schedule' => 'Di luar jadwal presensi yang berlaku.',
        'person_not_found' => 'Data pengguna tidak ditemukan.',
        'person_inactive' => 'Status pengguna tidak aktif.',
        'debounced' => 'Tap ganda dalam jeda waktu singkat diabaikan.',
    ],
];
