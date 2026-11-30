import type { EvaluationResult, PersonRecord } from './types';

export interface ScanModeOption {
    id: 'auto' | 'entry' | 'exit';
    label: string;
    icon: string;
}

export const SCAN_MODE_OPTIONS: ScanModeOption[] = [
    { id: 'auto', label: 'Otomatis', icon: '⚡' },
    { id: 'entry', label: 'Masuk', icon: '☀️' },
    { id: 'exit', label: 'Pulang', icon: '🌙' },
];

export const SCAN_CONTENT = {
    toolbar: {
        manualLookup: 'Pencarian Manual',
        classCounters: 'Rekap Kehadiran',
        registerCard: 'Daftar Kartu',
        lockTerminal: 'Kunci Terminal',
    },
    modeSwitcher: {
        label: 'Mode Presensi:',
    },
    idle: {
        bubble: 'Tempelkan kartu identitas untuk presensi! ✨',
        title: 'Selamat Datang!',
        subtitle: 'Tempelkan kartu RFID siswa, guru, atau staf ke sensor reader untuk mencatat kehadiran.',
        sensorReady: 'Sensor Siap Membaca',
    },
    manualInput: {
        placeholder: 'Masukkan atau tempelkan UID kartu (cth. A1B2C3D4)...',
        submit: 'Tap Kartu',
    },
    lookupModal: {
        title: 'Pencarian Manual (Offline)',
        subtitle: 'Cari siswa, guru, atau staf berdasarkan Nama, NIS/NIP, atau Kelas',
        searchAriaLabel: 'Cari data personil',
        emptySearch: (q: string) => `Tidak ditemukan data dengan kata kunci "${q}".`,
        emptyData: 'Belum ada data personil di perangkat ini.',
    },
    countersModal: {
        title: 'Rekap Kehadiran Per Kelas',
        totalLabel: 'Total Kehadiran Siswa',
        lateNote: (count: number) => `Termasuk ${count} siswa hadir terlambat`,
        emptyData: 'Belum ada data siswa terdaftar di snapshot lokal.',
    },
    pinModal: {
        lockTitle: 'Kiosk Terkunci',
        defaultTitle: 'Verifikasi PIN Operator',
        lockSubtitle: 'Masukkan PIN operator untuk membuka layar (gunakan keyboard angka atau klik tombol)',
        defaultSubtitle: 'Otorisasi diperlukan untuk tindakan ini',
        confirmButton: 'Konfirmasi PIN',
        cancelButton: 'Batalkan',
        clearButton: 'Hapus',
    },
} as const;

export function getPersonRoleLabel(person: Pick<PersonRecord, 'type' | 'class_group_name'>): string {
    if (person.type === 'teacher') {
        return 'Guru / Tenaga Pendidik';
    }
    if (person.type === 'staff') {
        return 'Staf / Karyawan';
    }
    return `Siswa • ${person.class_group_name ?? 'Tanpa Kelas'}`;
}

export function getGreetingBubble(result: EvaluationResult | null): string {
    if (!result) {
        return SCAN_CONTENT.idle.bubble;
    }

    const isTeacherOrStaff =
        result.person?.type === 'teacher' || result.person?.type === 'staff';

    switch (result.status) {
        case 'present':
            return isTeacherOrStaff
                ? 'Selamat datang, selamat bertugas hari ini! 💼'
                : 'Semangat belajar hari ini! 🌟';
        case 'late':
            return isTeacherOrStaff
                ? 'Tercatat masuk terlambat, semangat bertugas! 💼'
                : 'Yuk segera menuju kelas ya! 🏃';
        case 'checkout':
            return isTeacherOrStaff
                ? 'Terima kasih atas dedikasinya, hati-hati di jalan! 👋'
                : 'Hati-hati di jalan pulang ya! 👋';
        case 'duplicate_ignored':
            return 'Presensi Anda sudah tercatat! 👍';
        case 'unknown_identifier':
            return 'Kartu belum terdaftar, silakan daftarkan! 🏷️';
        case 'card_suspended':
            return 'Kartu ditangguhkan, hubungi tata usaha! ⚠️';
        case 'card_blocked':
            return 'Kartu diblokir, segera hubungi tata usaha! 🛑';
        case 'card_unassigned':
            return 'Kartu kosong, silakan daftarkan terlebih dahulu! ✨';
        case 'holiday_ignored':
            return 'Hari ini sekolah libur! 🏖️';
        default:
            return 'Presensi berhasil diproses! ✨';
    }
}

/**
 * Format a time string or ISO datetime into standard Indonesian time format (e.g. "pukul 07.05 WIB").
 * Properly converts UTC ISO strings (containing 'T' or 'Z') into the specified timezone.
 */
export function formatIndonesianTime(
    timeStr?: string | null,
    tzLabel?: string,
    includePukul: boolean = true,
    timeZone?: string
): string {
    if (!timeStr) return '';

    let cleanStr = timeStr.trim();
    const effectiveTimeZone = timeZone || (tzLabel && tzLabel.includes('/') ? tzLabel : 'Asia/Jakarta');
    const resolvedTzLabel = tzLabel && !tzLabel.includes('/') ? tzLabel : getTimezoneLabel(effectiveTimeZone);

    // If it's an ISO datetime string or contains date part, convert via Date in target timeZone
    if (cleanStr.includes('T') || (cleanStr.includes('-') && cleanStr.includes(':'))) {
        const d = new Date(cleanStr);
        if (!isNaN(d.getTime())) {
            const timeFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: effectiveTimeZone,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            });
            const [hh, mm] = timeFormatter.format(d).split(':');
            const prefix = includePukul ? 'pukul ' : '';
            return `${prefix}${hh}.${mm} ${resolvedTzLabel}`.trim();
        }
    }

    const match = cleanStr.match(/(\d{1,2}):(\d{2})/);
    if (!match) {
        return timeStr;
    }

    const hh = match[1].padStart(2, '0');
    const mm = match[2];

    const prefix = includePukul ? 'pukul ' : '';
    return `${prefix}${hh}.${mm} ${resolvedTzLabel}`.trim();
}

/**
 * Resolve standard Indonesian timezone abbreviation (WIB, WITA, WIT).
 */
export function getTimezoneLabel(tz?: string | null): string {
    if (!tz) return 'WIB';
    if (tz.includes('Makassar') || tz.includes('Ujung_Pandang') || tz.includes('WITA')) return 'WITA';
    if (tz.includes('Jayapura') || tz.includes('WIT')) return 'WIT';
    return 'WIB';
}
