<?php

declare(strict_types=1);

return [
    'severity' => [
        'low' => 'Rendah',
        'medium' => 'Sedang',
        'high' => 'Tinggi',
        'critical' => 'Kritis',
    ],
    'status' => [
        'pending' => 'Menunggu Tindakan',
        'investigating' => 'Sedang Diinvestigasi',
        'resolved' => 'Selesai Ditangani',
        'dismissed' => 'Diabaikan',
    ],
    'types' => [
        'clock_drift' => 'Clock Drift',
        'impossible_travel' => 'Impossible Travel',
        'unknown_credential' => 'Kartu Tak Dikenal',
        'rapid_duplicate' => 'Duplikasi Cepat',
    ],
    'columns' => [
        'created_at' => 'Waktu Kejadian',
        'type' => 'Jenis Anomali',
        'severity' => 'Tingkat Keparahan',
        'device' => 'Perangkat / Gerbang',
        'person' => 'Siswa / Personil',
        'unidentified' => 'Tidak Teridentifikasi',
        'status' => 'Status Review',
    ],
    'actions' => [
        'resolve' => 'Selesaikan',
        'resolution_notes' => 'Catatan Penyelesaian',
        'dismiss' => 'Abaikan',
    ],
];
