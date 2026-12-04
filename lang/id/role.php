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
        'order_help' => 'Semakin kecil nilainya, semakin tinggi tingkat wewenang (1 = Super Admin, 2 = Admin Sekolah).',
    ],
    'actions' => [
        'view_matrix' => 'Lihat Matriks Hak Akses',
        'reset_default' => 'Reset ke Standar',
        'reset_modal_heading' => 'Reset Peran Sistem ke Nilai Standar',
        'reset_desc_intro' => "Peran ':name' akan dikembalikan ke matriks izin standar sistem.\n\n",
        'reset_desc_added' => 'Izin kustom yang akan dihapus: :perms',
        'reset_desc_missing' => 'Izin standar yang akan dipulihkan: :perms',
        'reset_desc_match' => 'Peran ini saat ini sudah sesuai dengan standar sistem.',
        'reset_success_title' => 'Peran Berhasil Direset',
        'reset_success_body' => 'Peran :name telah dikembalikan ke izin standar.',
        'forbidden_higher_role' => 'Anda tidak memiliki hak untuk mengedit peran dengan tingkat wewenang lebih tinggi.',
    ],
];
