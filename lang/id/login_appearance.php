<?php

declare(strict_types=1);

return [
    'navigation_label' => 'Tampilan Index & Login',
    'title' => 'Tampilan Halaman Index & Login',
    'subheading' => 'Pilih gaya visual, tata letak, dan konfigurasi tampilan antarmuka halaman index landing & login aplikasi.',

    'themes' => [
        'classic' => [
            'label' => 'Classic (Default)',
            'description' => 'Tampilan standar bawaan Filament, bersih dan andal tanpa kustomisasi berat.',
        ],
        'retro' => [
            'label' => 'Retro Vintage',
            'description' => 'Nuansa kertas antik hangat, tipografi mesin tik klasik, dan stempel sekolah.',
        ],
        'animated' => [
            'label' => 'Living Animated',
            'description' => 'Latar dinamis hidup dengan animasi gradien mengalir dan mikro-interaksi halus.',
        ],
        'modern' => [
            'label' => 'Modern Classy',
            'description' => 'Tata letak bersih dengan kartu transparan dan identitas visual sekolah.',
        ],
    ],

    'sections' => [
        'theme_selection' => 'Pilih Gaya Desain Login',
        'theme_selection_subtitle' => 'Pilih gaya visual untuk halaman utama dan halaman masuk aplikasi.',
        'general' => 'Identitas & Informasi Umum',
        'behavior' => 'Perilaku & Komponen Formulir',
        'retro_options' => 'Kustomisasi Retro Vintage',
        'animated_options' => 'Kustomisasi Living Animated',
        'modern_options' => 'Kustomisasi Modern Classy',
        'preview' => 'Pratinjau Langsung (Live Preview)',
    ],

    'fields' => [
        'title' => 'Judul Login',
        'tagline' => 'Slogan / Keterangan',
        'accent_color' => 'Warna Aksen Utama',
        'show_remember_me' => 'Tampilkan Opsi "Ingat Saya"',
        'show_remember_me_desc' => 'Izinkan pengguna menyimpan sesi login mereka di perangkat.',
        'show_forgot_password' => 'Tampilkan Tombol "Lupa Kata Sandi"',
        'show_forgot_password_desc' => 'Tampilkan tautan bantuan pemulihan kata sandi.',
        'show_password_toggle' => 'Tampilkan Tombol Lihat Sandi (Mata)',
        'show_password_toggle_desc' => 'Tombol untuk menampilkan atau menyembunyikan karakter kata sandi.',
        'caps_hint' => 'Peringatan Tombol Caps Lock',
        'caps_hint_desc' => 'Tampilkan indikator peringatan saat tombol Caps Lock pada keyboard aktif.',
        'show_footer' => 'Tampilkan Catatan Kaki (Footer)',
        'footer_text' => 'Teks Catatan Kaki',
        'footer_placeholder' => '© 2026 School E-Presence...',

        // Retro
        'paper_tone' => 'Warna Dasar Kertas Antik',
        'paper_tones' => [
            'manila' => 'Krem Klasik (Manila)',
            'cream' => 'Krem Klasik (Manila)',
            'sepia' => 'Sepia Cokelat (Sepia)',
            'gray' => 'Abu Arsip (Vintage Gray)',
        ],
        'grain_intensity' => 'Intensitas Tekstur Grain (%)',
        'show_stamp' => 'Tampilkan Stempel Resmi Gerbang',
        'stamp_text' => 'Teks Stempel',

        // Animated
        'animation_style' => 'Gaya Animasi Latar',
        'animation_styles' => [
            'aurora' => 'Gradien Mengalir (Fluid Mesh Aurora)',
            'signal' => 'Gelombang Sinyal (RFID Pulse Waves)',
            'particles' => 'Partikel Titik Halus (Canvas Particles)',
            'gradient' => 'Gradien Mengalir (Fluid Mesh Aurora)',
            'bubbles' => 'Gelombang Sinyal (RFID Pulse Waves)',
        ],
        'animation_speed' => 'Kecepatan Animasi',
        'animation_speeds' => [
            'slow' => 'Perlahan & Tenang (Slow)',
            'normal' => 'Sedang / Normal',
            'fast' => 'Dinamis (Fast)',
        ],
        'animation_enabled' => 'Aktifkan Animasi Latar',
        'color_a' => 'Warna Gradien Pertama',
        'color_b' => 'Warna Gradien Kedua',

        // Modern
        'layout' => 'Tata Letak Kartu',
        'layouts' => [
            'split' => 'Bilah Belah Dua (Split Hero & Form)',
            'centered' => 'Kartu Kaca di Tengah (Centered Glass Card)',
        ],
        'overlay_opacity' => 'Transparansi Lapisan Gelap (%)',
        'glass_effect' => 'Efek Kaca Buram (Backdrop Blur Glass)',
        'show_feature_highlights' => 'Tampilkan Poin Keunggulan Sistem',
    ],

    'highlights' => [
        'attendance' => 'Presensi RFID Kilat Gerbang Sekolah',
        'parent' => 'Notifikasi Real-Time Wali Murid & WhatsApp',
        'offline' => 'Kiosk Mandiri Tahan Gangguan Jaringan',
    ],

    'actions' => [
        'save' => 'Simpan Pengaturan Tampilan',
        'saved_success' => 'Tampilan login berhasil diperbarui.',
        'reset' => 'Atur Ulang ke Classic Bawaan',
        'reset_confirm' => 'Apakah Anda yakin ingin mengembalikan seluruh pengaturan tampilan login ke Classic bawaan?',
        'open_tab' => 'Buka Tab Penuh',
        'device_desktop' => 'Tampilan Desktop',
        'device_mobile' => 'Tampilan Seluler',
        'mode_light' => 'Beralih ke Mode Terang',
        'mode_dark' => 'Beralih ke Mode Gelap',
        'toggle_dark_mode' => 'Beralih Mode Gelap / Terang',
        'back_home' => 'Beranda',
    ],

    'active_badge' => 'Aktif',

    'preview' => [
        'banner' => 'MODE PRATINJAU — Tombol autentikasi dinonaktifkan selama pratinjau.',
        'loading' => 'Memuat pratinjau tema...',
        'last_updated' => 'Terakhir diubah: :time',
        'target_index' => 'Halaman Index',
        'target_login' => 'Halaman Login',
        'mode_dark_short' => 'Gelap',
        'mode_light_short' => 'Terang',
    ],

    'index' => [
        'default_tagline' => 'Sistem Presensi RFID & Manajemen Kehadiran Sekolah',
        'menu_aria_label' => 'Menu Utama Presensi',
        'login_title' => 'Login Aplikasi',
        'login_desc' => 'Portal Masuk Guru, Staf TU & Administrator',
        'gate_scan_title' => 'Presensi Kehadiran',
        'gate_scan_desc' => 'Kiosk Scanner RFID Mandiri (Siswa & Pegawai)',
        'class_scan_title' => 'Presensi Kelas',
        'class_scan_desc' => 'Rekam Presensi Sesi Pelajaran & Tatap Muka',
        'footer_rights' => 'Hak cipta dilindungi.',
    ],

    'caps_lock' => 'Caps Lock sedang aktif',
    'caps_lock_warning' => 'Tombol Caps Lock aktif.',
    'preview_banner' => 'Pratinjau tampilan. Formulir ini tidak bisa dikirim.',

    'retro' => [
        'caption' => 'Buku Induk Presensi',
    ],

    'modern' => [
        'tagline' => 'Presensi siswa dan staf, tercatat sejak gerbang.',
        'greeting' => [
            'default' => 'Selamat datang',
            'morning' => 'Selamat pagi',
            'noon' => 'Selamat siang',
            'afternoon' => 'Selamat sore',
            'night' => 'Selamat malam',
        ],
        'point_1' => 'Kartu RFID terbaca di gerbang dalam hitungan detik.',
        'point_2' => 'Wali murid mendapat kabar saat anak tiba.',
        'point_3' => 'Tetap mencatat meski jaringan sedang terputus.',
    ],
];
