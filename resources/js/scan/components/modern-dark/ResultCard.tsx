import React from 'react';
import type { EvaluationResult } from '../../types';
import { formatScanTime, getPersonRoleLabel } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';

interface ResultCardProps {
    result: EvaluationResult | null;
    onRegisterCard?: (rawUid?: string) => void;
    timezone?: string;
}

export function ResultCard({ result, onRegisterCard, timezone = 'Asia/Jakarta' }: ResultCardProps) {
    const { locale, content } = useScanI18n();

    if (!result) {
        return (
            <div className="flex flex-col items-center justify-center p-12 rounded-3xl border-2 border-dashed border-slate-800 bg-slate-900/30 text-center text-slate-500 min-h-[420px]">
                <div className="w-24 h-24 rounded-full bg-slate-800/60 flex items-center justify-center mb-6 text-slate-400 animate-pulse">
                    <svg className="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                    </svg>
                </div>
                <h3 className="text-2xl font-bold text-slate-300 mb-2">{content.resultCard.idleTitle}</h3>
                <p className="text-sm text-slate-400 max-w-sm">
                    {content.resultCard.idleSubtitle}
                </p>
            </div>
        );
    }

    const { status, message, person, timestamp, late_minutes } = result;
    const statuses = content.resultCard.statuses;

    const statusConfigMap: Record<string, { bg: string; badgeBg: string; iconColor: string; label: string; icon: string }> = {
        present: {
            bg: 'bg-emerald-950/40 border-emerald-500/50',
            badgeBg: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
            iconColor: 'text-emerald-400',
            label: statuses.present,
            icon: 'M5 13l4 4L19 7',
        },
        late: {
            bg: 'bg-amber-950/40 border-amber-500/50',
            badgeBg: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
            iconColor: 'text-amber-400',
            label: statuses.late(late_minutes),
            icon: 'M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z',
        },
        checkout: {
            bg: 'bg-sky-950/40 border-sky-500/50',
            badgeBg: 'bg-sky-500/20 text-sky-300 border-sky-500/30',
            iconColor: 'text-sky-400',
            label: statuses.checkout,
            icon: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
        },
        duplicate_ignored: {
            bg: 'bg-slate-900/60 border-slate-700',
            badgeBg: 'bg-slate-700/50 text-slate-300 border-slate-600',
            iconColor: 'text-slate-400',
            label: statuses.duplicate_ignored,
            icon: 'M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        },
        card_suspended: {
            bg: 'bg-amber-950/40 border-amber-500/50',
            badgeBg: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
            iconColor: 'text-amber-400',
            label: statuses.card_suspended,
            icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        },
        card_blocked: {
            bg: 'bg-rose-950/50 border-rose-500/60',
            badgeBg: 'bg-rose-500/20 text-rose-300 border-rose-500/30',
            iconColor: 'text-rose-400',
            label: statuses.card_blocked,
            icon: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
        },
        unknown_identifier: {
            bg: 'bg-rose-950/40 border-rose-500/50',
            badgeBg: 'bg-rose-500/20 text-rose-300 border-rose-500/30',
            iconColor: 'text-rose-400',
            label: statuses.unknown_identifier,
            icon: 'M6 18L18 6M6 6l12 12',
        },
        card_unassigned: {
            bg: 'bg-rose-950/40 border-rose-500/50',
            badgeBg: 'bg-rose-500/20 text-rose-300 border-rose-500/30',
            iconColor: 'text-rose-400',
            label: statuses.card_unassigned,
            icon: 'M6 18L18 6M6 6l12 12',
        },
        holiday_ignored: {
            bg: 'bg-indigo-950/40 border-indigo-500/50',
            badgeBg: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
            iconColor: 'text-indigo-400',
            label: statuses.holiday_ignored,
            icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        },
    };

    const config = statusConfigMap[status as string] || {
        bg: 'bg-slate-900 border-slate-800',
        badgeBg: 'bg-slate-800 text-slate-300 border-slate-700',
        iconColor: 'text-slate-400',
        label: content.resultCard.fallbackStatus,
        icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    };

    const roleName = person ? getPersonRoleLabel(person, locale) : content.resultCard.unidentified;

    return (
        <div
            className={`flex flex-col md:flex-row items-center gap-8 p-8 md:p-10 rounded-3xl border-2 shadow-2xl backdrop-blur-xl transition-all duration-300 animate-in fade-in zoom-in-95 min-h-[420px] ${config.bg}`}
        >
            {/* Person Photo / Big Avatar */}
            <div className="relative shrink-0">
                {person?.photo_url ? (
                    <img
                        src={person.photo_url}
                        alt={person.name}
                        className="w-36 h-36 md:w-44 md:h-44 rounded-2xl object-cover border-4 border-slate-800 shadow-lg"
                    />
                ) : (
                    <div className="w-36 h-36 md:w-44 md:h-44 rounded-2xl bg-slate-800 border-4 border-slate-700 flex items-center justify-center text-4xl md:text-5xl font-black text-slate-300 shadow-lg uppercase">
                        {person?.name
                            ? person.name
                                  .split(' ')
                                  .slice(0, 2)
                                  .map((n) => n[0])
                                  .join('')
                            : '?'}
                    </div>
                )}
                <div
                    className={`absolute -bottom-2 -right-2 w-10 h-10 rounded-full flex items-center justify-center font-bold text-lg shadow-md border-2 border-slate-950 ${config.badgeBg}`}
                >
                    <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.5">
                        <path strokeLinecap="round" strokeLinejoin="round" d={config.icon} />
                    </svg>
                </div>
            </div>

            {/* Person Details & Result Status */}
            <div className="flex-1 flex flex-col justify-center text-center md:text-left gap-3">
                {/* Status Badge */}
                <div>
                    <span
                        className={`inline-flex items-center px-4 py-1.5 rounded-full text-xs md:text-sm font-black tracking-wider uppercase border shadow-sm ${config.badgeBg}`}
                    >
                        {config.label}
                    </span>
                </div>

                {/* Name */}
                <h2 className="text-3xl md:text-5xl font-black text-white tracking-tight leading-tight">
                    {person?.name ?? content.resultCard.unknownCard}
                </h2>

                {/* Subtitle / Role & NISN */}
                <div className="flex flex-wrap items-center justify-center md:justify-start gap-3 text-slate-300 text-sm md:text-base font-medium">
                    <span>{roleName}</span>
                    {person?.identifier_number && (
                        <>
                            <span className="text-slate-600">•</span>
                            <span className="font-mono text-slate-400 bg-slate-800/80 px-2 py-0.5 rounded border border-slate-700">
                                {person.identifier_number}
                            </span>
                        </>
                    )}
                </div>

                {/* Feedback Message */}
                <p className="text-base md:text-lg font-medium text-slate-300 mt-1">{message}</p>

                {/* Manual Lookup Hint (CRD-20, CRD-23) */}
                {result.hint && (
                    <div className="flex items-center justify-center md:justify-start gap-2 text-xs md:text-sm font-semibold text-amber-300 bg-amber-500/10 border border-amber-500/20 px-3 py-1.5 rounded-xl">
                        <svg className="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{result.hint}</span>
                    </div>
                )}

                {/* Unknown Card Register Action (CRD-20) */}
                {status === 'unknown_identifier' && onRegisterCard && (
                    <div className="flex justify-center md:justify-start pt-1">
                        <button
                            type="button"
                            onClick={() => onRegisterCard(result.raw_uid)}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg transition"
                        >
                            <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>{content.resultCard.registerCardBtn}</span>
                        </button>
                    </div>
                )}

                {/* Timestamp */}
                <div className="text-xs text-slate-400 font-mono mt-2 flex items-center justify-center md:justify-start gap-1.5">
                    <svg className="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{content.resultCard.recordedAt(formatScanTime(timestamp, undefined, true, timezone, locale))}</span>
                </div>
            </div>
        </div>
    );
}
