<?php

declare(strict_types=1);

return [
    'target_type' => [
        'all' => 'Semua Warga Sekolah',
        'grade' => 'Tingkat Kelas Tertentu',
        'class' => 'Kelas Tertentu',
    ],
    'status' => [
        'draft' => 'Draf',
        'scheduled' => 'Terjadwal',
        'sending' => 'Sedang Mengirim',
        'sent' => 'Terkirim',
        'cancelled' => 'Dibatalkan',
    ],
    'fields' => [
        'title' => 'Judul Pengumuman',
        'content' => 'Isi Pesan / Pengumuman',
        'target_type' => 'Target Penerima',
        'target_all' => 'Semua Wali Murid',
        'target_grade' => 'Per Tingkat / Jenjang',
        'target_class' => 'Per Rombel / Kelas',
        'target_id' => 'Pilih Jenjang / Kelas',
        'scheduled_at' => 'Jadwalkan Pengiriman (Opsional)',
        'scheduled_help' => 'Kosongkan untuk menyimpan sebagai draft atau mengirim langsung',
    ],
    'columns' => [
        'title' => 'Judul',
        'target' => 'Target',
        'col_all' => 'Semua Siswa',
        'col_grade' => 'Tingkat',
        'col_class' => 'Kelas',
        'status' => 'Status',
        'sent_count' => 'Terkirim',
        'published_at' => 'Waktu Terbit',
        'not_published' => 'Belum terbit',
    ],
    'actions' => [
        'send_now' => 'Kirim Sekarang',
    ],
];
