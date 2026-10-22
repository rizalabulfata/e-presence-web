<?php

declare(strict_types=1);

return [
    'roles' => [
        'super_admin' => 'Super Administrator (Platform)',
        'school_admin' => 'Administrator Sekolah',
        'principal' => 'Kepala Sekolah',
        'curriculum_head' => 'Waka Kurikulum',
        'student_affairs_head' => 'Waka Kesiswaan',
        'homeroom_teacher' => 'Wali Kelas',
        'teacher' => 'Guru Mata Pelajaran',
        'operator' => 'Operator Presensi',
    ],
    'descriptions' => [
        'super_admin' => 'Akses penuh ke seluruh sistem lintas sekolah dan manajemen tenant.',
        'school_admin' => 'Pengelola utama data sekolah, pengaturan scanner, dan hak akses pengguna.',
        'principal' => 'Pimpinan sekolah dengan akses pemantauan dashboard, laporan presensi, dan anomali.',
        'curriculum_head' => 'Pengelola kurikulum, jadwal pelajaran, kalender akademik, dan rekapitulasi kelas.',
        'student_affairs_head' => 'Pembina kesiswaan pengelola izin siswa, anomali disiplin, dan penerbitan kartu.',
        'homeroom_teacher' => 'Pendidik penanggung jawab rombel dengan akses verifikasi presensi dan izin siswa binaan.',
        'teacher' => 'Tenaga pendidik pengampu mata pelajaran dengan akses presensi sesi mengajar.',
        'operator' => 'Petugas operasional gerbang scanner dengan kemampuan input manual dan pendaftaran kartu.',
    ],
    'actions' => [
        'view_matrix' => 'Lihat Matriks Hak Akses',
    ],
];
