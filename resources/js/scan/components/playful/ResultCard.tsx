import React from 'react';
import type { EvaluationResult } from '../../types';
import { Icon } from './cartoon';
import { formatIndonesianTime } from '../../scan-content';

interface ResultCardProps {
    result: EvaluationResult | null;
    onRegisterCard?: (rawUid?: string) => void;
    timezone?: string;
}

interface StatusUi {
    bg: string; // card background (light tint, ink text stays readable)
    badge: string; // saturated sticker colour
    label: string;
    icon: string; // svg path
}

const STATUS_UI: Record<string, StatusUi> = {
    present: { bg: '#B8F5D3', badge: '#3DDC97', label: 'HADIR TEPAT WAKTU', icon: 'M5 13l4 4L19 7' },
    late: { bg: '#FFE69A', badge: '#FFD23F', label: 'TERLAMBAT', icon: 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z' },
    checkout: {
        bg: '#BDEBFB',
        badge: '#4CC9F0',
        label: 'PRESENSI PULANG',
        icon: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
    },
    duplicate_ignored: {
        bg: '#F3ECD9',
        badge: '#FFFFFF',
        label: 'TAP GANDA DIABAIKAN',
        icon: 'M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2',
    },
    card_suspended: {
        bg: '#FFCFA3',
        badge: '#FF8A3D',
        label: 'KARTU DITANGGUHKAN',
        icon: 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    card_blocked: {
        bg: '#FFA9C3',
        badge: '#FF6B9D',
        label: 'KARTU DIBLOKIR',
        icon: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
    },
    unknown_identifier: {
        bg: '#FFD3E0',
        badge: '#FF6B9D',
        label: 'KARTU TIDAK TERDAFTAR',
        icon: 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    holiday_ignored: {
        bg: '#DDD4FF',
        badge: '#B7A6FF',
        label: 'HARI LIBUR',
        icon: 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z',
    },
};

const FALLBACK_UI: StatusUi = {
    bg: '#FFFFFF',
    badge: '#FFFFFF',
    label: 'PRESENSI',
    icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
};

const ICON_CLOCK = 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z';
const ICON_BULB =
    'M9 21h6m-3-18a6 6 0 00-3.5 10.9c.6.5 1 1.2 1 2V16h5v-.1c0-.8.4-1.5 1-2A6 6 0 0012 3z';

export function ResultCard({ result, onRegisterCard, timezone = 'Asia/Jakarta' }: ResultCardProps) {
    if (!result) {
        return (
            <div className="sc-card flex flex-col items-center justify-center p-10 text-center min-h-[420px] gap-5">
                <svg viewBox="0 0 200 150" className="w-48 h-36" aria-hidden="true">
                    {/* sensor pad */}
                    <rect x="30" y="112" width="140" height="26" rx="13" fill="#4CC9F0" stroke="#1F1633" strokeWidth="4" />
                    <rect x="62" y="122" width="76" height="6" rx="3" fill="#1F1633" opacity=".35" />
                    {/* waves */}
                    <g fill="none" stroke="#1F1633" strokeWidth="4" strokeLinecap="round">
                        <path className="sc-pulse" d="M80 98 q20 10 40 0" />
                        <path className="sc-pulse" d="M70 86 q30 16 60 0" />
                        <path className="sc-pulse" d="M60 74 q40 22 80 0" />
                    </g>
                    {/* floating card */}
                    <g className="sc-float">
                        <rect x="62" y="14" width="76" height="50" rx="12" fill="#FFD23F" stroke="#1F1633" strokeWidth="4" />
                        <rect x="72" y="24" width="16" height="12" rx="3" fill="#fff" stroke="#1F1633" strokeWidth="2.5" />
                        <path d="M72 50 h40" stroke="#1F1633" strokeWidth="4" strokeLinecap="round" />
                    </g>
                </svg>
                <div className="space-y-2">
                    <h3 className="text-2xl md:text-3xl font-black">Tempelkan Kartu RFID</h3>
                    <p className="text-sm md:text-base font-semibold max-w-sm mx-auto" style={{ color: 'var(--muted)' }}>
                        Arahkan kartu siswa atau pegawai ke sensor scanner untuk mencatat presensi secara otomatis.
                    </p>
                </div>
            </div>
        );
    }

    const { status, message, person, timestamp, late_minutes } = result;
    const ui = STATUS_UI[status as string] ?? FALLBACK_UI;
    const label = status === 'late' ? `TERLAMBAT (${late_minutes} Menit)` : ui.label;

    const roleName = person
        ? ({
              student: `Siswa • ${person.class_group_name ?? 'Tanpa Kelas'}`,
              teacher: 'Guru / Tenaga Pendidik',
              staff: 'Tenaga Kependidikan / Tata Usaha',
          } as Record<string, string>)[person.type] ?? 'Person'
        : 'Tidak Teridentifikasi';

    const initials = person?.name
        ? person.name
              .split(' ')
              .slice(0, 2)
              .map((n) => n[0])
              .join('')
        : '?';

    return (
        <div
            className="sc-card flex flex-col md:flex-row items-center gap-8 p-8 md:p-10 min-h-[420px]"
            style={{ background: ui.bg }}
            role="status"
            aria-live="polite"
        >
            {/* Person Photo / Big Avatar */}
            <div className="relative shrink-0 -rotate-2">
                {person?.photo_url ? (
                    <img
                        src={person.photo_url}
                        alt={person.name}
                        decoding="async"
                        className="w-36 h-36 md:w-44 md:h-44 rounded-3xl object-cover bg-white"
                        style={{ border: '4px solid var(--ink)', boxShadow: '6px 6px 0 var(--ink)' }}
                    />
                ) : (
                    <div
                        className="w-36 h-36 md:w-44 md:h-44 rounded-3xl bg-white flex items-center justify-center text-5xl font-black uppercase"
                        style={{ border: '4px solid var(--ink)', boxShadow: '6px 6px 0 var(--ink)' }}
                    >
                        {initials}
                    </div>
                )}
                <div
                    className="absolute -bottom-3 -right-3 w-12 h-12 rounded-full flex items-center justify-center rotate-2"
                    style={{ background: ui.badge, border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                >
                    <Icon d={ui.icon} className="w-6 h-6" />
                </div>
            </div>

            {/* Person Details & Result Status */}
            <div className="flex-1 min-w-0 flex flex-col justify-center text-center md:text-left gap-3">
                <div>
                    <span
                        className="sc-sticker inline-flex items-center px-4 py-1.5 text-xs md:text-sm uppercase tracking-wider"
                        style={{ background: ui.badge }}
                    >
                        {label}
                    </span>
                </div>

                <h2 className="text-3xl md:text-5xl font-black tracking-tight leading-tight break-words">
                    {person?.name ?? 'Kartu Belum Dikenali'}
                </h2>

                <div className="flex flex-wrap items-center justify-center md:justify-start gap-2.5 text-sm md:text-base font-bold">
                    <span className="sc-sticker px-3 py-1" style={{ boxShadow: '2px 2px 0 var(--ink)' }}>
                        {roleName}
                    </span>
                    {person?.identifier_number && (
                        <span
                            className="font-mono px-3 py-1 rounded-xl bg-white"
                            style={{ border: '3px solid var(--ink)' }}
                        >
                            {person.identifier_number}
                        </span>
                    )}
                </div>

                <p className="text-base md:text-lg font-bold mt-1">{message}</p>

                {/* Manual Lookup Hint (CRD-20, CRD-23) */}
                {result.hint && (
                    <div
                        className="sc-alert inline-flex items-center justify-center md:justify-start gap-2 self-center md:self-start text-xs md:text-sm"
                        style={{ background: 'var(--sun)' }}
                    >
                        <Icon d={ICON_BULB} className="w-4 h-4 shrink-0" />
                        <span>{result.hint}</span>
                    </div>
                )}

                {/* Unknown Card Register Action (CRD-20) */}
                {status === 'unknown_identifier' && onRegisterCard && (
                    <div className="flex justify-center md:justify-start pt-1">
                        <button
                            type="button"
                            onClick={() => onRegisterCard(result.raw_uid)}
                            className="sc-btn inline-flex items-center gap-2 px-4 py-2 text-sm text-white"
                            style={{ background: 'var(--grape)' }}
                        >
                            <Icon d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" className="w-4 h-4" />
                            Daftarkan Kartu Ini (Operator)
                        </button>
                    </div>
                )}

                <div className="text-xs font-mono font-bold mt-2 flex items-center justify-center md:justify-start gap-1.5" style={{ color: 'var(--muted)' }}>
                    <Icon d={ICON_CLOCK} className="w-4 h-4" />
                    <span>Tercatat {formatIndonesianTime(timestamp, undefined, true, timezone)}</span>
                </div>
            </div>
        </div>
    );
}
