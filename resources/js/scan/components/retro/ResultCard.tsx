import React from 'react';
import type { EvaluationResult } from '../../types';
import { Icon } from './retro';
import { formatScanTime, getPersonRoleLabel } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';

interface ResultCardProps {
    result: EvaluationResult | null;
    onRegisterCard?: (rawUid?: string) => void;
    timezone?: string;
}

interface StatusStyle {
    color: string;
    icon: string;
}

const STATUS_STYLE: Record<string, StatusStyle> = {
    present: { color: '#2F7A3E', icon: 'M5 13l4 4L19 7' },
    late: { color: '#B86E0B', icon: 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z' },
    checkout: {
        color: '#2B6A8C',
        icon: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
    },
    duplicate_ignored: {
        color: '#6F5E4C',
        icon: 'M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2',
    },
    card_suspended: {
        color: '#C9531C',
        icon: 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    card_blocked: {
        color: '#A6372A',
        icon: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
    },
    unknown_identifier: {
        color: '#8E2D4A',
        icon: 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    card_unassigned: {
        color: '#8E2D4A',
        icon: 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    holiday_ignored: {
        color: '#6B4C8A',
        icon: 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z',
    },
};

const FALLBACK_STYLE: StatusStyle = {
    color: '#3A2A1F',
    icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
};

const ICON_BULB = 'M9 21h6m-3-18a6 6 0 00-3.5 10.9c.6.5 1 1.2 1 2V16h5v-.1c0-.8.4-1.5 1-2A6 6 0 0012 3z';

/** Form-style row with a dotted leader, like a library card. */
function Field({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="flex items-baseline gap-2">
            <dt className="rt-caps text-[11px] rt-muted shrink-0">{label}</dt>
            <span className="flex-1 min-w-4 border-b-2 border-dotted translate-y-[-3px]" style={{ borderColor: 'rgba(58,42,31,.45)' }} aria-hidden="true" />
            <dd className="text-sm md:text-base font-bold text-right min-w-0 break-words">{children}</dd>
        </div>
    );
}

export function ResultCard({ result, onRegisterCard, timezone = 'Asia/Jakarta' }: ResultCardProps) {
    const { locale, content } = useScanI18n();

    if (!result) {
        return (
            <div className="rt-card flex flex-col items-center justify-center p-10 text-center min-h-[420px] gap-5">
                <svg viewBox="0 0 220 170" className="w-56 h-44" aria-hidden="true">
                    {/* card slides into the reader (drawn behind the body so it disappears into the slot) */}
                    <g className="rt-insert">
                        <rect x="70" y="8" width="80" height="54" rx="8" fill="#E3A82B" stroke="#3A2A1F" strokeWidth="4" />
                        <rect x="70" y="22" width="80" height="10" fill="#3A2A1F" />
                        <path d="M80 48 h30" stroke="#3A2A1F" strokeWidth="4" strokeLinecap="round" />
                    </g>
                    {/* reader body */}
                    <rect x="38" y="70" width="144" height="82" rx="12" fill="#D8C7A0" stroke="#3A2A1F" strokeWidth="4" />
                    <path d="M46 78 q60 -6 128 0" stroke="#fff" strokeOpacity=".5" strokeWidth="4" strokeLinecap="round" fill="none" />
                    <rect x="58" y="84" width="104" height="10" rx="5" fill="#2B2118" />
                    <g stroke="#3A2A1F" strokeWidth="3" strokeLinecap="round">
                        <path d="M60 118 h40 M60 128 h40 M60 138 h40" />
                    </g>
                    <circle className="rt-lampblink" cx="150" cy="128" r="8" fill="#FFC53D" stroke="#3A2A1F" strokeWidth="3" />
                    {/* waves */}
                    <g fill="none" stroke="#3A2A1F" strokeWidth="3" strokeLinecap="round">
                        <path className="rt-pulse" d="M182 70 q10 -8 20 0" />
                        <path className="rt-pulse" d="M178 60 q14 -14 28 0" />
                    </g>
                </svg>
                <div className="space-y-2">
                    <h3 className="rt-display text-2xl md:text-3xl uppercase tracking-wide">{content.resultCard.idleTitle}</h3>
                    <p className="text-sm md:text-base italic max-w-sm mx-auto rt-muted">
                        {content.resultCard.idleSubtitle}
                    </p>
                </div>
            </div>
        );
    }

    const { status, message, person, timestamp, late_minutes } = result;
    const ui = STATUS_STYLE[status as string] ?? FALLBACK_STYLE;
    const statuses = content.resultCard.statuses;
    const label =
        status === 'late'
            ? statuses.late(late_minutes)
            : status in statuses
            ? (statuses[status as Exclude<keyof typeof statuses, 'late'>] as string)
            : content.resultCard.fallbackStatus;

    const roleName = person ? getPersonRoleLabel(person, locale) : content.resultCard.unidentified;

    const initials = person?.name
        ? person.name
              .split(' ')
              .slice(0, 2)
              .map((n) => n[0])
              .join('')
        : '?';

    return (
        <div
            className="rt-card flex flex-col md:flex-row items-center gap-8 p-8 md:p-10 pl-10 md:pl-14 min-h-[420px]"
            role="status"
            aria-live="polite"
        >
            {/* status spine + perforation */}
            <div aria-hidden="true" className="absolute left-0 top-0 bottom-0 w-4" style={{ background: ui.color, borderRight: '2px solid var(--ink)' }} />
            <div aria-hidden="true" className="absolute top-0 bottom-0 left-6 border-l-2 border-dashed" style={{ borderColor: 'rgba(58,42,31,.35)' }} />

            {/* Polaroid photo */}
            <div className="relative shrink-0 -rotate-2">
                <div
                    aria-hidden="true"
                    className="absolute -top-3 left-1/2 -translate-x-1/2 w-20 h-6 rotate-3 z-10"
                    style={{ background: 'rgba(227,168,43,.8)', border: '1px solid rgba(58,42,31,.35)' }}
                />
                <div
                    className="p-3 pb-10 relative"
                    style={{ background: 'var(--paper3)', border: '2px solid var(--ink)', boxShadow: '5px 6px 0 rgba(58,42,31,.35)' }}
                >
                    {person?.photo_url ? (
                        <img
                            src={person.photo_url}
                            alt={person.name}
                            decoding="async"
                            className="w-36 h-36 md:w-44 md:h-44 object-cover block"
                            style={{ border: '2px solid var(--ink)', background: '#E8DCC0' }}
                        />
                    ) : (
                        <div
                            className="w-36 h-36 md:w-44 md:h-44 flex items-center justify-center rt-display text-5xl uppercase"
                            style={{ border: '2px solid var(--ink)', background: '#E8DCC0' }}
                        >
                            {initials}
                        </div>
                    )}
                    <span className="absolute bottom-2.5 left-0 right-0 text-center rt-mono text-[11px] font-bold uppercase tracking-widest rt-muted">
                        {locale === 'en' ? 'Attendance Card' : 'Kartu Presensi'}
                    </span>
                </div>
            </div>

            {/* Details */}
            <div className="flex-1 min-w-0 w-full flex flex-col justify-center gap-4 text-center md:text-left">
                {/* Rubber stamp */}
                <div className="flex justify-center md:justify-start">
                    <div
                        className="rt-stamp inline-flex items-center gap-2.5 px-4 py-1.5"
                        style={{ color: ui.color, border: `4px double ${ui.color}`, borderRadius: 6, background: 'rgba(255,253,246,.55)' }}
                    >
                        <Icon d={ui.icon} className="w-6 h-6" />
                        <span className="rt-display text-lg md:text-2xl uppercase tracking-[.14em]">{label}</span>
                    </div>
                </div>

                <h2 className="rt-display text-3xl md:text-5xl leading-tight break-words">
                    {person?.name ?? content.resultCard.unknownCard}
                </h2>

                <p className="text-base md:text-lg italic">{message}</p>

                <dl className="space-y-2 pt-1">
                    <Field label={content.resultCard.fields.type}>{roleName}</Field>
                    {person?.identifier_number && (
                        <Field label={content.resultCard.fields.idNumber}>
                            <span className="rt-mono">{person.identifier_number}</span>
                        </Field>
                    )}
                    <Field label={content.resultCard.fields.time}>
                        <span className="rt-mono">{formatScanTime(timestamp, undefined, true, timezone, locale)}</span>
                    </Field>
                </dl>

                {/* Manual Lookup Hint (CRD-20, CRD-23) */}
                {result.hint && (
                    <div className="rt-note flex items-center gap-2 text-left" style={{ background: '#F5DC9C' }}>
                        <Icon d={ICON_BULB} className="w-4 h-4 shrink-0" />
                        <span>
                            <b className="rt-caps mr-1.5">NB.</b>
                            {result.hint}
                        </span>
                    </div>
                )}

                {/* Unknown Card Register Action (CRD-20) */}
                {status === 'unknown_identifier' && onRegisterCard && (
                    <div className="flex justify-center md:justify-start">
                        <button
                            type="button"
                            onClick={() => onRegisterCard(result.raw_uid)}
                            className="rt-btn rt-b-teal inline-flex items-center gap-2 px-4 py-2 text-xs"
                        >
                            <Icon d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" className="w-4 h-4" />
                            {content.resultCard.registerCardBtn}
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}
