<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Administrator (Platform)',
        'foundation' => 'Pengurus Yayasan',
        'school_admin' => 'Administrator Sekolah',
        'staff' => 'Staf / Tenaga Kependidikan',
        'homeroom_teacher' => 'Wali Kelas / Guru',
        'guardian' => 'Wali Murid / Orang Tua',
    ],
    'descriptions' => [
        'super_admin' => 'Akses penuh ke seluruh sistem tata kelola platform dan manajemen tenant sekolah.',
        'foundation' => 'Pengurus yayasan dengan hak pemantauan seluruh unit sekolah, dashboard agregat, dan anomali.',
        'school_admin' => 'Pengelola utama data sekolah, pengaturan scanner, dan hak akses pengguna di tingkat sekolah.',
        'staff' => 'Staf tata usaha dan operator gerbang dengan akses operasional kartu RFID, pendaftaran, dan presensi harian.',
        'homeroom_teacher' => 'Pendidik penanggung jawab rombel dengan akses verifikasi presensi kelas dan izin siswa.',
        'guardian' => 'Orang tua atau wali siswa dengan akses pemantauan presensi dan pengajuan izin siswa binaan.',
    ],
    'fields' => [
        'order' => 'Tingkat / Urutan Hirarki',
    ],
    'actions' => [
        'view_matrix' => 'Lihat Matriks Hak Akses',
    ],
];
