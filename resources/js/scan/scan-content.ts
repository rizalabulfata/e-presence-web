import type { EvaluationResult, PersonRecord } from './types';

export type ScanLocale = 'id' | 'en';

export interface ScanModeOption {
    id: 'auto' | 'entry' | 'exit';
    label: string;
}

export interface EarlyReasonOption {
    id: string;
    label: string;
}

export interface ScanContent {
    brand: {
        defaultSchoolName: string;
        kioskSubtitle: string;
        footerTagline: (schoolName: string) => string;
    };
    modeSwitcher: {
        label: string;
        ariaLabel: string;
    };
    toolbar: {
        navAria: string;
        manualLookup: string;
        classCounters: string;
        registerCard: string;
        lock: string;
        lockTitle: string;
        lockAria: string;
    };
    statusBar: {
        muteTitle: string;
        unmuteTitle: string;
        online: string;
        offline: string;
        sync: string;
        queued: (count: number) => string;
        settingsAria: string;
        languageAria: string;
    };
    idle: {
        title: string;
        subtitle: string;
        sensorReady: string;
        scanAreaAria: string;
        recentAreaAria: string;
    };
    manualInput: {
        placeholder: string;
        submit: string;
        ariaLabel: string;
    };
    recentScans: {
        title: string;
        empty: string;
        activitiesCount: (count: number) => string;
        unknownCard: string;
        rfidTag: string;
        syncStatus: {
            synced: string;
            failed: string;
            syncing: string;
            pending: string;
        };
    };
    resultCard: {
        idleTitle: string;
        idleSubtitle: string;
        unknownCard: string;
        unidentified: string;
        recordedAt: (time: string) => string;
        registerCardBtn: string;
        fallbackStatus: string;
        noClass: string;
        personTypes: {
            student: (className: string) => string;
            teacher: string;
            staff: string;
            person: string;
        };
        fields: {
            type: string;
            idNumber: string;
            time: string;
        };
        statuses: {
            present: string;
            late: (minutes?: number) => string;
            checkout: string;
            duplicate_ignored: string;
            card_suspended: string;
            card_blocked: string;
            unknown_identifier: string;
            card_unassigned: string;
            holiday_ignored: string;
        };
    };
    lookupModal: {
        title: string;
        subtitle: string;
        searchPlaceholder: string;
        searchAriaLabel: string;
        emptySearch: (query: string) => string;
        emptyData: string;
        markPresent: string;
        idLabel: string;
        statusPresent: string;
        statusLate: string;
        teacherRole: string;
        staffRole: string;
    };
    countersModal: {
        title: string;
        subtitle: string;
        totalLabel: string;
        studentsCount: (arrived: number, total: number, pct: number) => string;
        completeBadge: string;
        lateIncluded: (count: number) => string;
        empty: string;
        noClass: string;
    };
    pinModal: {
        defaultTitle: string;
        defaultSubtitle: string;
        lockTitle: string;
        lockSubtitle: string;
        digitsEntered: (count: number) => string;
        minDigitsError: string;
        wrongPinError: string;
        clear: string;
        backspaceAria: string;
        confirm: string;
        cancel: string;
    };
    pairingModal: {
        title: string;
        subtitle: string;
        defaultDeviceName: string;
        defaultLocation: string;
        lastCardUpdate: string;
        errorFallback: string;
        errorSystem: string;
        emailLabel: string;
        emailPlaceholder: string;
        passwordLabel: string;
        deviceNameLabel: string;
        locationLabel: string;
        connecting: string;
        submitBtn: string;
        closeAria: string;
    };
    registrationModal: {
        title: string;
        subtitle: string;
        offlineTitle: string;
        offlineDesc: string;
        offlineCloseBtn: string;
        authPrompt: string;
        emailLabel: string;
        emailPlaceholder: string;
        passwordLabel: string;
        authenticating: string;
        loginBtn: string;
        loginFail: string;
        searchStep: string;
        searchPlaceholder: string;
        searching: string;
        studentLabel: string;
        staffLabel: string;
        noNis: string;
        hasCardBadge: string;
        changeBtn: string;
        uidStep: string;
        uidPlaceholder: string;
        cardNumStep: string;
        cardNumPlaceholder: string;
        cancelBtn: string;
        submittingBtn: string;
        submitBtn: string;
        errSelectPerson: string;
        errUidRequired: string;
        errSearchFail: string;
        errSearchSystem: string;
        errAssignFail: string;
        errAssignSystem: string;
        successRegistered: (name: string) => string;
    };
    earlyModal: {
        title: string;
        subtitle: (timeStr: string) => string;
        earlyBadge: (minutes: number) => string;
        selectReasonLabel: string;
        otherNotesLabel: (required: boolean) => string;
        notesPlaceholder: string;
        errNoReason: string;
        errNoOtherNotes: string;
        submitting: string;
        submitBtn: string;
        cancelBtn: string;
        otherReasonId: string;
        studentReasons: EarlyReasonOption[];
        staffReasons: EarlyReasonOption[];
    };
    retro: {
        telegramLabel: string;
        closeAria: string;
    };
    ruleEngine: {
        unregisteredOnline: string;
        unregisteredOffline: string;
        unregisteredHint: string;
        cardSuspended: string;
        cardSuspendedHint: string;
        cardBlocked: string;
        cardBlockedHint: string;
        cardInactive: string;
        cardInactiveHint: string;
        personNotFound: string;
        personNotFoundHint: string;
        duplicateTooFast: (minutes: number) => string;
        holidayDefaultName: string;
        holidayMessage: (name: string) => string;
        duplicateCheckout: (timeStr: string) => string;
        duplicateCheckin: (timeStr: string) => string;
        earlyCheckoutRequireReason: (minutes: number, timeStr: string) => string;
        checkoutSuccess: string;
        entrySuccess: string;
        entryLate: (minutes: number) => string;
        earlyCheckoutCommitted: (minutes: number, timeStr: string) => string;
        manualEntrySuccess: string;
        manualCheckoutSuccess: string;
        manualLateSuccess: (minutes: number) => string;
        manualOperatorNote: string;
        earlyNotePrefix: string;
    };
}

const MODE_OPTIONS_BY_LOCALE: Record<ScanLocale, ScanModeOption[]> = {
    id: [
        { id: 'auto', label: 'Otomatis' },
        { id: 'entry', label: 'Masuk Saja' },
        { id: 'exit', label: 'Pulang Saja' },
    ],
    en: [
        { id: 'auto', label: 'Automatic' },
        { id: 'entry', label: 'Check-In Only' },
        { id: 'exit', label: 'Check-Out Only' },
    ],
};

const CONTENT_BY_LOCALE: Record<ScanLocale, ScanContent> = {
    id: {
        brand: {
            defaultSchoolName: 'Terminal Sekolah',
            kioskSubtitle: 'Terminal Kiosk Presensi',
            footerTagline: (schoolName) => `${schoolName} - Sistem Presensi Kartu RFID`,
        },
        modeSwitcher: {
            label: 'Mode Terminal:',
            ariaLabel: 'Pilih mode presensi',
        },
        toolbar: {
            navAria: 'Aksi operator',
            manualLookup: 'Presensi Manual',
            classCounters: 'Rekap Kelas',
            registerCard: 'Daftarkan Kartu',
            lock: 'Kunci',
            lockTitle: 'Kunci Terminal',
            lockAria: 'Kunci Terminal Operator',
        },
        statusBar: {
            muteTitle: 'Bisukan Suara',
            unmuteTitle: 'Aktifkan Suara',
            online: 'ONLINE',
            offline: 'OFFLINE',
            sync: 'Sinkron',
            queued: (count) => `${count} Antre`,
            settingsAria: 'Pengaturan Perangkat',
            languageAria: 'Pilih bahasa',
        },
        idle: {
            title: 'Tempelkan Kartu RFID',
            subtitle: 'Arahkan kartu siswa atau pegawai ke sensor scanner.',
            sensorReady: 'Sensor Siap Memindai',
            scanAreaAria: 'Area presensi',
            recentAreaAria: 'Riwayat scan terbaru',
        },
        manualInput: {
            placeholder: 'Tempelkan kartu pada RFID reader, atau ketik UID untuk simulasi...',
            submit: 'Simulasi Tap',
            ariaLabel: 'Simulasi UID kartu',
        },
        recentScans: {
            title: 'Riwayat Tap Terakhir',
            empty: 'Belum ada riwayat tap presensi sesi ini.',
            activitiesCount: (count) => `${count} aktivitas`,
            unknownCard: 'Kartu Belum Dikenali',
            rfidTag: 'Tag RFID',
            syncStatus: {
                synced: 'Sinkron',
                failed: 'Gagal',
                syncing: 'Mengunggah',
                pending: 'Lokal',
            },
        },
        resultCard: {
            idleTitle: 'Tempelkan Kartu RFID',
            idleSubtitle: 'Arahkan kartu siswa atau pegawai ke sensor scanner untuk mencatat presensi secara otomatis.',
            unknownCard: 'Kartu Belum Dikenali',
            unidentified: 'Tidak Teridentifikasi',
            recordedAt: (time) => `Tercatat ${time}`,
            registerCardBtn: 'Daftarkan Kartu Ini (Operator)',
            fallbackStatus: 'PRESENSI',
            noClass: 'Tanpa Kelas',
            personTypes: {
                student: (className) => `Siswa • ${className}`,
                teacher: 'Guru / Tenaga Pendidik',
                staff: 'Tenaga Kependidikan / Tata Usaha',
                person: 'Pengguna',
            },
            fields: {
                type: 'Jenis',
                idNumber: 'No. Induk',
                time: 'Waktu',
            },
            statuses: {
                present: 'HADIR TEPAT WAKTU',
                late: (minutes) => (minutes ? `TERLAMBAT (${minutes} Menit)` : 'TERLAMBAT'),
                checkout: 'PRESENSI PULANG',
                duplicate_ignored: 'TAP GANDA DIABAIKAN',
                card_suspended: 'KARTU DITANGGUHKAN',
                card_blocked: 'KARTU DIBLOKIR',
                unknown_identifier: 'KARTU TIDAK TERDAFTAR',
                card_unassigned: 'KARTU BELUM TERHUBUNG',
                holiday_ignored: 'HARI LIBUR',
            },
        },
        lookupModal: {
            title: 'Presensi Manual (Tanpa Kartu)',
            subtitle: 'Gunakan bila kartu tertinggal atau tidak terbaca. Memerlukan otorisasi PIN Operator.',
            searchPlaceholder: 'Ketik nama atau nomor induk...',
            searchAriaLabel: 'Cari siswa atau pegawai',
            emptySearch: (query) => `Tidak ditemukan data untuk "${query}".`,
            emptyData: 'Belum ada data roster tersedia di perangkat ini.',
            markPresent: 'Tandai Hadir',
            idLabel: 'No. Induk',
            statusPresent: 'Hadir',
            statusLate: 'Terlambat',
            teacherRole: 'Guru',
            staffRole: 'Staf',
        },
        countersModal: {
            title: 'Rekap Kehadiran Per Kelas',
            subtitle: 'Hitungan agregat langsung di perangkat scanner',
            totalLabel: 'Total Kehadiran Seluruh Siswa',
            studentsCount: (arrived, total, pct) => `${arrived} / ${total} Siswa (${pct}%)`,
            completeBadge: 'LENGKAP',
            lateIncluded: (count) => `Termasuk ${count} siswa hadir terlambat`,
            empty: 'Belum ada data siswa terdaftar di snapshot lokal.',
            noClass: 'Tanpa Kelas',
        },
        pinModal: {
            defaultTitle: 'Otorisasi PIN Operator',
            defaultSubtitle: 'Masukkan 4–6 digit PIN untuk mengakses fitur ini.',
            lockTitle: 'Terminal Terkunci',
            lockSubtitle: 'Masukkan PIN Operator untuk membuka kembali kiosk.',
            digitsEntered: (count) => `${count} digit dimasukkan`,
            minDigitsError: 'PIN minimal 4 digit.',
            wrongPinError: 'PIN salah. Silakan coba lagi.',
            clear: 'Hapus',
            backspaceAria: 'Hapus satu digit',
            confirm: 'Konfirmasi PIN',
            cancel: 'Batalkan',
        },
        pairingModal: {
            title: 'Pasangkan Terminal Kiosk',
            subtitle: 'Hubungkan perangkat ini ke akun sekolah',
            defaultDeviceName: 'Kiosk Gerbang Utama',
            defaultLocation: 'Gerbang Utama',
            lastCardUpdate: 'Pembaruan Kartu Terakhir:',
            errorFallback: 'Gagal memasangkan perangkat.',
            errorSystem: 'Terjadi kesalahan sistem saat pairing.',
            emailLabel: 'Email Operator / Admin',
            emailPlaceholder: 'operator@sekolah.sch.id',
            passwordLabel: 'Kata Sandi Operator',
            deviceNameLabel: 'Nama Perangkat',
            locationLabel: 'Lokasi Kiosk',
            connecting: 'Menghubungkan...',
            submitBtn: 'Pasangkan & Unduh Data Roster',
            closeAria: 'Tutup',
        },
        registrationModal: {
            title: 'Pendaftaran Kartu RFID Kiosk',
            subtitle: 'Mode pendaftaran langsung operator di scanner.',
            offlineTitle: 'Perangkat Sedang Offline',
            offlineDesc:
                "Pendaftaran kartu baru secara instan memerlukan koneksi internet aktif ke server. Kartu yang baru saja ditap telah disimpan ke antrean offline ('Unassigned Queue') dan dapat dihubungkan nanti melalui Panel Admin.",
            offlineCloseBtn: 'Tutup & Simpan di Antrean',
            authPrompt: 'Masukkan kredensial akun operator untuk mengotorisasi pendaftaran kartu baru.',
            emailLabel: 'Email Operator',
            emailPlaceholder: 'operator@sekolah.sch.id',
            passwordLabel: 'Kata Sandi',
            authenticating: 'Memverifikasi...',
            loginBtn: 'Masuk sebagai Operator',
            loginFail: 'Login operator gagal.',
            searchStep: 'Cari Calon Pemilik (Nama / NIS / NIP)',
            searchPlaceholder: 'Ketik minimal 2 karakter...',
            searching: 'Mencari...',
            studentLabel: 'Siswa',
            staffLabel: 'Staf',
            noNis: 'Tanpa NIS',
            hasCardBadge: 'Ada Kartu',
            changeBtn: 'Ganti',
            uidStep: 'UID Kartu RFID (Otomatis dari Tap atau Manual)',
            uidPlaceholder: 'cth. 04A1B2C3D4',
            cardNumStep: 'Nomor / Label Tercetak pada Kartu (Opsional)',
            cardNumPlaceholder: 'cth. CRD-2026-001',
            cancelBtn: 'Batal',
            submittingBtn: 'Mendaftarkan...',
            submitBtn: 'Konfirmasi & Daftarkan',
            errSelectPerson: 'Pilih siswa atau staf terlebih dahulu.',
            errUidRequired: 'UID Kartu RFID wajib diisi atau ditap.',
            errSearchFail: 'Gagal mencari calon pemilik kartu.',
            errSearchSystem: 'Terjadi kesalahan saat mencari nama/NIS.',
            errAssignFail: 'Gagal menugaskan kartu.',
            errAssignSystem: 'Gagal mendaftarkan kartu RFID.',
            successRegistered: (name) => `Berhasil! Kartu terdaftar untuk ${name}.`,
        },
        earlyModal: {
            title: 'Pulang Lebih Awal Terdeteksi',
            subtitle: (timeStr) => `Jam kepulangan resmi belum tiba (${timeStr}). Alasan wajib diisi!`,
            earlyBadge: (minutes) => `${minutes} m Lebih Awal`,
            selectReasonLabel: 'Pilih Alasan Pulang Lebih Awal (Wajib):',
            otherNotesLabel: (required) => `Catatan Tambahan ${required ? '(Wajib)' : '(Opsional)'}:`,
            notesPlaceholder: 'Contoh: Dijemput orang tua karena demam tinggi',
            errNoReason: 'Silakan pilih alasan pulang lebih awal terlebih dahulu.',
            errNoOtherNotes: 'Silakan isi keterangan tambahan untuk alasan ini.',
            submitting: 'Menyimpan...',
            submitBtn: 'Simpan Alasan & Catat Pulang',
            cancelBtn: 'Batalkan Tap (Tidak Jadi Pulang)',
            otherReasonId: 'mendesak',
            studentReasons: [
                { id: 'sakit', label: 'Sakit / Pulang via UKS' },
                { id: 'izin_keluarga', label: 'Izin Urusan Keluarga' },
                { id: 'dispensasi', label: 'Dispensasi Lomba / Tugas Sekolah' },
                { id: 'mendesak', label: 'Keperluan Mendesak Lainnya' },
            ],
            staffReasons: [
                { id: 'sakit', label: 'Sakit / Izin Kesehatan' },
                { id: 'izin_keluarga', label: 'Izin Urusan Keluarga' },
                { id: 'tugas_luar', label: 'Dinas Luar / Rapat Eksternal' },
                { id: 'mendesak', label: 'Keperluan Mendesak Lainnya' },
            ],
        },
        retro: {
            telegramLabel: 'Telegram Kiosk',
            closeAria: 'Tutup',
        },
        ruleEngine: {
            unregisteredOnline: 'Kartu Belum Terdaftar',
            unregisteredOffline:
                'Kartu belum terdaftar (disimpan offline). Pendaftaran kartu baru memerlukan koneksi internet.',
            unregisteredHint: 'Gunakan tombol Presensi Manual untuk presensi tanpa kartu.',
            cardSuspended: 'Kartu Ditangguhkan (Hilang/Tertinggal)',
            cardSuspendedHint: 'Silakan gunakan tombol Presensi Manual operator untuk mencatat kehadiran.',
            cardBlocked: 'Kartu Diblokir Permanen',
            cardBlockedHint: 'Kartu dilaporkan hilang atau dicuri. Hubungi staf tata usaha untuk penggantian.',
            cardInactive: 'Kartu Tidak Aktif',
            cardInactiveHint: 'Silakan hubungi staf tata usaha.',
            personNotFound: 'Data Siswa / Pegawai Tidak Ditemukan',
            personNotFoundHint: 'Silakan gunakan tombol Presensi Manual operator.',
            duplicateTooFast: (minutes) => `Tap Terlalu Cepat (Tunggu ${minutes} menit)`,
            holidayDefaultName: 'Libur Sekolah',
            holidayMessage: (name) => `Hari Libur (${name})`,
            duplicateCheckout: (timeStr) => `Presensi Pulang Hari Ini Sudah Tercatat (${timeStr})`,
            duplicateCheckin: (timeStr) => `Presensi Masuk Hari Ini Sudah Tercatat (${timeStr})`,
            earlyCheckoutRequireReason: (minutes, timeStr) =>
                `Pulang Lebih Awal (${minutes} menit sebelum jadwal ${timeStr}) — Wajib isi alasan`,
            checkoutSuccess: 'Presensi Pulang Berhasil',
            entrySuccess: 'Presensi Masuk Berhasil',
            entryLate: (minutes) => `Presensi Masuk Terlambat (${minutes} m)`,
            earlyCheckoutCommitted: (minutes, timeStr) =>
                `Presensi Pulang Lebih Awal (${minutes} menit sebelum jadwal ${timeStr})`,
            manualEntrySuccess: 'Presensi Masuk Tercatat (Manual)',
            manualCheckoutSuccess: 'Presensi Pulang Tercatat (Manual)',
            manualLateSuccess: (minutes) => `Presensi Masuk Terlambat Manual (${minutes} m)`,
            manualOperatorNote: 'Tandai manual oleh operator',
            earlyNotePrefix: 'Pulang Lebih Awal',
        },
    },
    en: {
        brand: {
            defaultSchoolName: 'School Terminal',
            kioskSubtitle: 'Attendance Kiosk Terminal',
            footerTagline: (schoolName) => `${schoolName} - RFID Card Attendance System`,
        },
        modeSwitcher: {
            label: 'Terminal Mode:',
            ariaLabel: 'Select attendance mode',
        },
        toolbar: {
            navAria: 'Operator actions',
            manualLookup: 'Manual Attendance',
            classCounters: 'Class Summary',
            registerCard: 'Register Card',
            lock: 'Lock',
            lockTitle: 'Lock Terminal',
            lockAria: 'Lock Operator Terminal',
        },
        statusBar: {
            muteTitle: 'Mute Sound',
            unmuteTitle: 'Enable Sound',
            online: 'ONLINE',
            offline: 'OFFLINE',
            sync: 'Sync',
            queued: (count) => `${count} Queued`,
            settingsAria: 'Device Settings',
            languageAria: 'Select language',
        },
        idle: {
            title: 'Tap RFID Card',
            subtitle: 'Hold your student or staff card near the scanner sensor.',
            sensorReady: 'Sensor Ready to Scan',
            scanAreaAria: 'Attendance scan area',
            recentAreaAria: 'Recent scan history',
        },
        manualInput: {
            placeholder: 'Tap card on the RFID reader, or type UID to simulate...',
            submit: 'Simulate Tap',
            ariaLabel: 'Simulate card UID',
        },
        recentScans: {
            title: 'Recent Taps',
            empty: 'No attendance taps recorded in this session yet.',
            activitiesCount: (count) => `${count} taps`,
            unknownCard: 'Unrecognized Card',
            rfidTag: 'RFID Tag',
            syncStatus: {
                synced: 'Synced',
                failed: 'Failed',
                syncing: 'Uploading',
                pending: 'Local',
            },
        },
        resultCard: {
            idleTitle: 'Tap RFID Card',
            idleSubtitle: 'Hold your student or staff card near the scanner sensor to record attendance automatically.',
            unknownCard: 'Unrecognized Card',
            unidentified: 'Unidentified',
            recordedAt: (time) => `Recorded at ${time}`,
            registerCardBtn: 'Register This Card (Operator)',
            fallbackStatus: 'ATTENDANCE',
            noClass: 'No Class',
            personTypes: {
                student: (className) => `Student • ${className}`,
                teacher: 'Teacher / Faculty',
                staff: 'Staff / Administration',
                person: 'User',
            },
            fields: {
                type: 'Role',
                idNumber: 'ID Number',
                time: 'Time',
            },
            statuses: {
                present: 'PRESENT ON TIME',
                late: (minutes) => (minutes ? `LATE (${minutes} Min)` : 'LATE'),
                checkout: 'CHECKED OUT',
                duplicate_ignored: 'DUPLICATE TAP IGNORED',
                card_suspended: 'CARD SUSPENDED',
                card_blocked: 'CARD BLOCKED',
                unknown_identifier: 'UNREGISTERED CARD',
                card_unassigned: 'UNASSIGNED CARD',
                holiday_ignored: 'HOLIDAY',
            },
        },
        lookupModal: {
            title: 'Manual Attendance (No Card)',
            subtitle: 'Use when a card is forgotten or unreadable. Requires Operator PIN authorization.',
            searchPlaceholder: 'Type name or ID number...',
            searchAriaLabel: 'Search student or staff',
            emptySearch: (query) => `No matching record found for "${query}".`,
            emptyData: 'No roster data available on this device yet.',
            markPresent: 'Mark Present',
            idLabel: 'ID No.',
            statusPresent: 'Present',
            statusLate: 'Late',
            teacherRole: 'Teacher',
            staffRole: 'Staff',
        },
        countersModal: {
            title: 'Attendance Summary by Class',
            subtitle: 'Live aggregated count from this scanner device',
            totalLabel: 'Total Student Attendance',
            studentsCount: (arrived, total, pct) => `${arrived} / ${total} Students (${pct}%)`,
            completeBadge: 'COMPLETE',
            lateIncluded: (count) => `Includes ${count} late arrivals`,
            empty: 'No students registered in the local snapshot yet.',
            noClass: 'No Class',
        },
        pinModal: {
            defaultTitle: 'Operator PIN Authorization',
            defaultSubtitle: 'Enter 4–6 digit PIN to access this feature.',
            lockTitle: 'Terminal Locked',
            lockSubtitle: 'Enter Operator PIN to unlock the kiosk.',
            digitsEntered: (count) => `${count} digits entered`,
            minDigitsError: 'PIN must be at least 4 digits.',
            wrongPinError: 'Incorrect PIN. Please try again.',
            clear: 'Clear',
            backspaceAria: 'Delete last digit',
            confirm: 'Confirm PIN',
            cancel: 'Cancel',
        },
        pairingModal: {
            title: 'Pair Kiosk Terminal',
            subtitle: 'Connect this device to your school account',
            defaultDeviceName: 'Main Gate Kiosk',
            defaultLocation: 'Main Gate',
            lastCardUpdate: 'Last Card Update:',
            errorFallback: 'Failed to pair device.',
            errorSystem: 'A system error occurred during pairing.',
            emailLabel: 'Operator / Admin Email',
            emailPlaceholder: 'operator@school.edu',
            passwordLabel: 'Operator Password',
            deviceNameLabel: 'Device Name',
            locationLabel: 'Kiosk Location',
            connecting: 'Connecting...',
            submitBtn: 'Pair & Download Roster Data',
            closeAria: 'Close',
        },
        registrationModal: {
            title: 'Kiosk RFID Card Registration',
            subtitle: 'Direct operator registration mode at the scanner.',
            offlineTitle: 'Device is Offline',
            offlineDesc:
                "Instant card registration requires an active server connection. Any recently tapped unknown card was saved to the offline 'Unassigned Queue' and can be linked later from the Admin Panel.",
            offlineCloseBtn: 'Close & Keep in Queue',
            authPrompt: 'Enter operator credentials to authorize new card registration.',
            emailLabel: 'Operator Email',
            emailPlaceholder: 'operator@school.edu',
            passwordLabel: 'Password',
            authenticating: 'Verifying...',
            loginBtn: 'Sign In as Operator',
            loginFail: 'Operator login failed.',
            searchStep: 'Find Owner (Name / Student ID / Staff ID)',
            searchPlaceholder: 'Type at least 2 characters...',
            searching: 'Searching...',
            studentLabel: 'Student',
            staffLabel: 'Staff',
            noNis: 'No ID',
            hasCardBadge: 'Has Card',
            changeBtn: 'Change',
            uidStep: 'RFID Card UID (From Tap or Manual Entry)',
            uidPlaceholder: 'e.g. 04A1B2C3D4',
            cardNumStep: 'Printed Card Number / Label (Optional)',
            cardNumPlaceholder: 'e.g. CRD-2026-001',
            cancelBtn: 'Cancel',
            submittingBtn: 'Registering...',
            submitBtn: 'Confirm & Register',
            errSelectPerson: 'Please select a student or staff member first.',
            errUidRequired: 'RFID card UID is required.',
            errSearchFail: 'Failed to search candidate owners.',
            errSearchSystem: 'An error occurred while searching.',
            errAssignFail: 'Failed to assign card.',
            errAssignSystem: 'Failed to register RFID card.',
            successRegistered: (name) => `Success! Card registered for ${name}.`,
        },
        earlyModal: {
            title: 'Early Departure Detected',
            subtitle: (timeStr) => `Official dismissal time has not started (${timeStr}). A reason is required.`,
            earlyBadge: (minutes) => `${minutes}m Early`,
            selectReasonLabel: 'Select Early Departure Reason (Required):',
            otherNotesLabel: (required) => `Additional Notes ${required ? '(Required)' : '(Optional)'}:`,
            notesPlaceholder: 'Example: Picked up by parent due to high fever',
            errNoReason: 'Please select an early departure reason first.',
            errNoOtherNotes: 'Please enter additional notes for this reason.',
            submitting: 'Saving...',
            submitBtn: 'Save Reason & Record Check-Out',
            cancelBtn: 'Cancel Tap (Do Not Check Out)',
            otherReasonId: 'mendesak',
            studentReasons: [
                { id: 'sakit', label: 'Illness / Clinic Dismissal' },
                { id: 'izin_keluarga', label: 'Family Permission' },
                { id: 'dispensasi', label: 'Competition / School Assignment' },
                { id: 'mendesak', label: 'Other Urgent Matter' },
            ],
            staffReasons: [
                { id: 'sakit', label: 'Illness / Medical Leave' },
                { id: 'izin_keluarga', label: 'Family Matter' },
                { id: 'tugas_luar', label: 'External Duty / Meeting' },
                { id: 'mendesak', label: 'Other Urgent Matter' },
            ],
        },
        retro: {
            telegramLabel: 'Kiosk Telegram',
            closeAria: 'Close',
        },
        ruleEngine: {
            unregisteredOnline: 'Unregistered Card',
            unregisteredOffline:
                'Unregistered card (queued offline). Registering a new card requires an internet connection.',
            unregisteredHint: 'Use the Manual Attendance button to record attendance without a card.',
            cardSuspended: 'Card Suspended (Lost/Misplaced)',
            cardSuspendedHint: 'Please use the operator Manual Attendance button to record attendance.',
            cardBlocked: 'Card Permanently Blocked',
            cardBlockedHint: 'Card was reported lost or stolen. Please contact the school office for replacement.',
            cardInactive: 'Inactive Card',
            cardInactiveHint: 'Please contact the school office.',
            personNotFound: 'Student / Staff Record Not Found',
            personNotFoundHint: 'Please use the operator Manual Attendance button.',
            duplicateTooFast: (minutes) => `Tapped Too Soon (Wait ${minutes} min)`,
            holidayDefaultName: 'School Holiday',
            holidayMessage: (name) => `Holiday (${name})`,
            duplicateCheckout: (timeStr) => `Check-Out Already Recorded Today (${timeStr})`,
            duplicateCheckin: (timeStr) => `Check-In Already Recorded Today (${timeStr})`,
            earlyCheckoutRequireReason: (minutes, timeStr) =>
                `Early Departure (${minutes} min before ${timeStr}) — Reason required`,
            checkoutSuccess: 'Check-Out Recorded',
            entrySuccess: 'Check-In Recorded',
            entryLate: (minutes) => `Late Check-In (${minutes} min)`,
            earlyCheckoutCommitted: (minutes, timeStr) =>
                `Early Departure Recorded (${minutes} min before ${timeStr})`,
            manualEntrySuccess: 'Check-In Recorded (Manual)',
            manualCheckoutSuccess: 'Check-Out Recorded (Manual)',
            manualLateSuccess: (minutes) => `Manual Late Check-In (${minutes} min)`,
            manualOperatorNote: 'Marked manually by operator',
            earlyNotePrefix: 'Early Departure',
        },
    },
};

export const SCAN_MODE_OPTIONS: ScanModeOption[] = MODE_OPTIONS_BY_LOCALE.id;
export const SCAN_CONTENT: ScanContent = CONTENT_BY_LOCALE.id;

export function normalizeScanLocale(locale?: string | null): ScanLocale {
    return locale === 'en' ? 'en' : 'id';
}

export function getScanModeOptions(locale: ScanLocale = 'id'): ScanModeOption[] {
    return MODE_OPTIONS_BY_LOCALE[locale] ?? MODE_OPTIONS_BY_LOCALE.id;
}

export function getScanContent(locale: ScanLocale = 'id'): ScanContent {
    return CONTENT_BY_LOCALE[locale] ?? CONTENT_BY_LOCALE.id;
}

export function getPersonRoleLabel(person: PersonRecord, locale: ScanLocale = 'id'): string {
    const content = getScanContent(locale);
    if (person.type === 'student') {
        return content.resultCard.personTypes.student(person.class_group_name ?? content.resultCard.noClass);
    }
    if (person.type === 'teacher') {
        return content.resultCard.personTypes.teacher;
    }
    if (person.type === 'staff') {
        return content.resultCard.personTypes.staff;
    }
    return content.resultCard.personTypes.person;
}

export function getGreetingBubble(result: EvaluationResult | null, locale: ScanLocale = 'id'): string {
    if (!result) {
        return locale === 'en' ? 'Tap your ID card to record attendance.' : 'Tempelkan kartu identitas untuk presensi.';
    }

    const firstName = result.person?.name?.split(' ')[0];

    if (locale === 'en') {
        switch (result.status) {
            case 'present':
                return firstName ? `Welcome, ${firstName}. Have a great day!` : 'Welcome. Have a great day!';
            case 'late':
                return firstName ? `Good morning, ${firstName}. You arrived a little late today.` : 'You arrived a little late today.';
            case 'checkout':
                return firstName ? `See you tomorrow, ${firstName}. Take care on your way home.` : 'See you tomorrow. Take care on your way home.';
            case 'duplicate_ignored':
                return 'Attendance already recorded recently.';
            case 'unknown_identifier':
            case 'card_unassigned':
                return 'Card is not registered in the system yet.';
            case 'card_suspended':
                return 'Card is temporarily suspended.';
            case 'card_blocked':
                return 'Card is blocked. Please contact the school office.';
            case 'holiday_ignored':
                return 'Today is a holiday.';
            default:
                return 'Card scanned.';
        }
    }

    switch (result.status) {
        case 'present':
            return firstName ? `Selamat datang, ${firstName}. Selamat beraktivitas.` : 'Selamat datang. Selamat beraktivitas.';
        case 'late':
            return firstName ? `Selamat pagi, ${firstName}. Hari ini sedikit terlambat.` : 'Hari ini sedikit terlambat.';
        case 'checkout':
            return firstName ? `Sampai jumpa besok, ${firstName}. Hati-hati di jalan.` : 'Sampai jumpa besok. Hati-hati di jalan.';
        case 'duplicate_ignored':
            return 'Presensi sudah tercatat baru saja.';
        case 'unknown_identifier':
        case 'card_unassigned':
            return 'Kartu belum terdaftar di sistem.';
        case 'card_suspended':
            return 'Kartu sedang ditangguhkan.';
        case 'card_blocked':
            return 'Kartu diblokir. Hubungi kantor sekolah.';
        case 'holiday_ignored':
            return 'Hari ini libur.';
        default:
            return 'Kartu dipindai.';
    }
}

export function getTimezoneLabel(timezone?: string, locale: ScanLocale = 'id'): string {
    if (!timezone || timezone === 'Asia/Jakarta') {
        return 'WIB';
    }
    if (timezone === 'Asia/Makassar') {
        return 'WITA';
    }
    if (timezone === 'Asia/Jayapura') {
        return 'WIT';
    }

    try {
        const parts = new Intl.DateTimeFormat(locale === 'en' ? 'en-US' : 'id-ID', {
            timeZone: timezone,
            timeZoneName: 'short',
        }).formatToParts(new Date());
        return parts.find((p) => p.type === 'timeZoneName')?.value || timezone;
    } catch {
        return timezone;
    }
}

export function formatScanTime(
    timeStr?: string | number | Date | null,
    tzLabel?: string,
    includePrefix = true,
    timeZone = 'Asia/Jakarta',
    locale: ScanLocale = 'id'
): string {
    const label = tzLabel ?? getTimezoneLabel(timeZone, locale);
    const prefix = locale === 'en' ? '' : 'Pukul ';

    if (!timeStr) {
        const now = new Date();
        const formatted = new Intl.DateTimeFormat(locale === 'en' ? 'en-GB' : 'id-ID', {
            timeZone,
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        })
            .format(now)
            .replace('.', ':');
        return `${includePrefix ? prefix : ''}${formatted} ${label}`.trim();
    }

    if (typeof timeStr === 'string' && /^\d{1,2}:\d{2}(:\d{2})?$/.test(timeStr.trim())) {
        const [h, m] = timeStr.trim().split(':');
        return `${includePrefix ? prefix : ''}${h.padStart(2, '0')}:${m.padStart(2, '0')} ${label}`.trim();
    }

    const d = timeStr instanceof Date ? timeStr : new Date(timeStr);
    if (Number.isNaN(d.getTime())) {
        return `${includePrefix ? prefix : ''}${String(timeStr)} ${label}`.trim();
    }

    const formatted = new Intl.DateTimeFormat(locale === 'en' ? 'en-GB' : 'id-ID', {
        timeZone,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    })
        .format(d)
        .replace('.', ':');

    return `${includePrefix ? prefix : ''}${formatted} ${label}`.trim();
}

export function formatIndonesianTime(
    timeStr?: string | number | Date | null,
    tzLabel?: string,
    includePrefix = true,
    timeZone = 'Asia/Jakarta'
): string {
    return formatScanTime(timeStr, tzLabel, includePrefix, timeZone, 'id');
}
