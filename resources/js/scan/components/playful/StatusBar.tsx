import React, { useState, useEffect, memo } from 'react';
import { sound } from '../../audio';
import { useScanI18n } from '../../ScanLocaleContext';
import { Icon } from './cartoon';

interface StatusBarProps {
    schoolName: string;
    timezone?: string;
    isOnline: boolean;
    pendingCount: number;
    onManualSync: () => void;
    onOpenPairing: () => void;
    isSyncing?: boolean;
}

// The 1-second tick lives in its own component so the rest of the bar never re-renders with it.
const Clock = memo(function Clock({ timezone = 'Asia/Jakarta', locale = 'id' }: { timezone?: string; locale?: 'id' | 'en' }) {
    const [now, setNow] = useState(() => new Date());

    useEffect(() => {
        const interval = setInterval(() => setNow(new Date()), 1000);
        return () => clearInterval(interval);
    }, []);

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

    return (
        <div className="hidden md:flex flex-col items-center">
            <span
                className="font-mono text-2xl font-black tracking-wider px-4 py-1 rounded-xl"
                style={{ background: 'var(--ink)', color: 'var(--sun)' }}
            >
                {timeFmt.format(now)}
            </span>
            <span className="text-xs font-bold mt-1.5" style={{ color: 'var(--muted)' }}>
                {dateFmt.format(now)}
            </span>
        </div>
    );
});

const ICON_VOLUME =
    'M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z';
const ICON_MUTED =
    'M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15zM17 14l4-4m0 4l-4-4';
const ICON_SYNC =
    'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15';
const ICON_GEAR =
    'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z';
const ICON_CAP =
    'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z';

export function StatusBar({
    schoolName,
    timezone,
    isOnline,
    pendingCount,
    onManualSync,
    onOpenPairing,
    isSyncing = false,
}: StatusBarProps) {
    const [isMuted, setIsMuted] = useState(sound.isSoundMuted());
    const { locale, content, switchLocale } = useScanI18n();

    const toggleMute = () => {
        const next = !isMuted;
        sound.setMuted(next);
        setIsMuted(next);
    };

    return (
        <header className="sc-card flex flex-wrap items-center justify-between gap-4 px-5 py-3.5 select-none">
            {/* School Brand */}
            <div className="flex items-center gap-3 min-w-0">
                <div
                    className="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 -rotate-3"
                    style={{ background: 'var(--sun)', border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                >
                    <Icon d={ICON_CAP} className="w-6 h-6" />
                </div>
                <div className="min-w-0">
                    <h1 className="text-lg md:text-xl font-black tracking-tight leading-tight truncate">{schoolName}</h1>
                    <p className="text-xs font-bold" style={{ color: 'var(--muted)' }}>
                        {content.brand.kioskSubtitle}
                    </p>
                </div>
            </div>

            <Clock timezone={timezone} locale={locale} />

            {/* Actions & Connection Status */}
            <div className="flex flex-wrap items-center gap-2.5">
                <div
                    role="group"
                    aria-label={content.statusBar.languageAria}
                    className="sc-sticker flex items-center p-1 gap-1"
                    style={{ boxShadow: '2px 2px 0 var(--ink)' }}
                >
                    {(['id', 'en'] as const).map((loc) => (
                        <button
                            key={loc}
                            type="button"
                            onClick={() => switchLocale(loc)}
                            aria-pressed={locale === loc}
                            className="px-2.5 py-1 rounded-lg text-[11px] font-black uppercase transition-colors cursor-pointer"
                            style={{
                                background: locale === loc ? 'var(--ink)' : 'transparent',
                                color: locale === loc ? 'var(--sun)' : 'var(--ink)',
                            }}
                        >
                            {loc.toUpperCase()}
                        </button>
                    ))}
                </div>

                <button
                    type="button"
                    onClick={toggleMute}
                    aria-pressed={isMuted}
                    aria-label={isMuted ? content.statusBar.unmuteTitle : content.statusBar.muteTitle}
                    title={isMuted ? content.statusBar.unmuteTitle : content.statusBar.muteTitle}
                    className="sc-btn w-11 h-11 flex items-center justify-center"
                    style={{ background: isMuted ? 'var(--pink)' : '#fff' }}
                >
                    <Icon d={isMuted ? ICON_MUTED : ICON_VOLUME} />
                </button>

                <div
                    role="status"
                    className="sc-sticker flex items-center gap-2 px-3 py-2 text-xs"
                    style={{ background: isOnline ? 'var(--mint)' : 'var(--tang)' }}
                >
                    <span
                        className={`w-2.5 h-2.5 rounded-full ${isOnline ? 'animate-pulse' : ''}`}
                        style={{ background: 'var(--ink)' }}
                    />
                    <span>{isOnline ? content.statusBar.online : content.statusBar.offline}</span>
                </div>

                <button
                    type="button"
                    onClick={onManualSync}
                    disabled={isSyncing}
                    className="sc-btn flex items-center gap-1.5 px-3 py-2 text-xs"
                    style={{ background: pendingCount > 0 ? 'var(--sun)' : '#fff' }}
                >
                    <Icon d={ICON_SYNC} className={`w-4 h-4 ${isSyncing ? 'animate-spin' : ''}`} />
                    <span>{pendingCount > 0 ? content.statusBar.queued(pendingCount) : content.statusBar.sync}</span>
                </button>

                <button
                    type="button"
                    onClick={onOpenPairing}
                    aria-label={content.statusBar.settingsAria}
                    title={content.statusBar.settingsAria}
                    className="sc-btn w-11 h-11 flex items-center justify-center bg-white"
                >
                    <Icon d={ICON_GEAR} />
                </button>
            </div>
        </header>
    );
}
