import React, { useState, useEffect } from 'react';
import { sound } from '../../audio';
import { useScanI18n } from '../../ScanLocaleContext';

interface StatusBarProps {
    schoolName: string;
    timezone?: string;
    isOnline: boolean;
    pendingCount: number;
    onManualSync: () => void;
    onOpenPairing: () => void;
    isSyncing?: boolean;
}

export function StatusBar({
    schoolName,
    timezone = 'Asia/Jakarta',
    isOnline,
    pendingCount,
    onManualSync,
    onOpenPairing,
    isSyncing = false,
}: StatusBarProps) {
    const { locale, content, switchLocale } = useScanI18n();
    const [currentTime, setCurrentTime] = useState('');
    const [currentDate, setCurrentDate] = useState('');
    const [isMuted, setIsMuted] = useState(sound.isSoundMuted());

    useEffect(() => {
        const intlLocale = locale === 'en' ? 'en-US' : 'id-ID';
        const timeFmt = new Intl.DateTimeFormat(intlLocale, {
            timeZone: timezone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });
        const dateFmt = new Intl.DateTimeFormat(intlLocale, {
            timeZone: timezone,
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });

        const updateClock = () => {
            const now = new Date();
            setCurrentTime(timeFmt.format(now));
            setCurrentDate(dateFmt.format(now));
        };

        updateClock();
        const interval = setInterval(updateClock, 1000);
        return () => clearInterval(interval);
    }, [timezone, locale]);

    const toggleMute = () => {
        const next = !isMuted;
        sound.setMuted(next);
        setIsMuted(next);
    };

    return (
        <header className="flex flex-wrap items-center justify-between px-6 py-4 bg-slate-900/80 backdrop-blur-md border-b border-slate-800 text-slate-100 select-none">
            {/* School Brand */}
            <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-indigo-600/30 border border-indigo-500/40 flex items-center justify-center text-indigo-400 font-bold">
                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                </div>
                <div>
                    <h1 className="text-base font-bold tracking-tight text-white">{schoolName}</h1>
                    <p className="text-xs text-slate-400 font-medium">{content.brand.kioskSubtitle}</p>
                </div>
            </div>

            {/* Central Clock */}
            <div className="hidden md:flex flex-col items-center">
                <span className="text-2xl font-black font-mono tracking-wider text-indigo-300">{currentTime}</span>
                <span className="text-xs text-slate-400">{currentDate}</span>
            </div>

            {/* Actions & Connection Status */}
            <div className="flex flex-wrap items-center gap-2.5">
                <div
                    role="group"
                    aria-label={content.statusBar.languageAria}
                    className="inline-flex items-center rounded-lg bg-slate-800 border border-slate-700 p-0.5"
                >
                    {(['id', 'en'] as const).map((loc) => (
                        <button
                            key={loc}
                            type="button"
                            onClick={() => switchLocale(loc)}
                            aria-pressed={locale === loc}
                            className={`px-2.5 py-1 rounded-md text-xs font-bold uppercase transition cursor-pointer ${
                                locale === loc
                                    ? 'bg-indigo-600 text-white'
                                    : 'text-slate-400 hover:text-white'
                            }`}
                        >
                            {loc.toUpperCase()}
                        </button>
                    ))}
                </div>

                {/* Audio Toggle */}
                <button
                    onClick={toggleMute}
                    aria-label={isMuted ? content.statusBar.unmuteTitle : content.statusBar.muteTitle}
                    title={isMuted ? content.statusBar.unmuteTitle : content.statusBar.muteTitle}
                    className={`p-2 rounded-lg border transition ${
                        isMuted
                            ? 'bg-red-500/10 border-red-500/30 text-red-400 hover:bg-red-500/20'
                            : 'bg-slate-800 border-slate-700 text-slate-300 hover:bg-slate-700'
                    }`}
                >
                    {isMuted ? (
                        <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                        </svg>
                    ) : (
                        <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                        </svg>
                    )}
                </button>

                {/* Online / Offline Badge */}
                <div
                    className={`flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-semibold ${
                        isOnline
                            ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400'
                            : 'bg-amber-500/10 border-amber-500/30 text-amber-400'
                    }`}
                >
                    <span className={`w-2.5 h-2.5 rounded-full ${isOnline ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400'}`} />
                    <span>{isOnline ? content.statusBar.online : content.statusBar.offline}</span>
                </div>

                {/* Pending Outbox Sync Button */}
                <button
                    onClick={onManualSync}
                    disabled={isSyncing}
                    className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition ${
                        pendingCount > 0
                            ? 'bg-amber-500/20 border-amber-500/40 text-amber-300 hover:bg-amber-500/30'
                            : 'bg-slate-800 border-slate-700 text-slate-300 hover:bg-slate-700'
                    }`}
                >
                    <svg
                        className={`w-4 h-4 ${isSyncing ? 'animate-spin text-indigo-400' : ''}`}
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>{pendingCount > 0 ? content.statusBar.queued(pendingCount) : content.statusBar.sync}</span>
                </button>

                {/* Pairing Settings Button */}
                <button
                    onClick={onOpenPairing}
                    aria-label={content.statusBar.settingsAria}
                    title={content.statusBar.settingsAria}
                    className="p-2 rounded-lg border border-slate-700 bg-slate-800 text-slate-300 hover:bg-slate-700 transition"
                >
                    <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </button>
            </div>
        </header>
    );
}
