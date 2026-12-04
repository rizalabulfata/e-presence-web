import React, { useState, useEffect, memo } from 'react';
import { sound } from '../../audio';
import { useScanI18n } from '../../ScanLocaleContext';
import { Icon } from './retro';

interface StatusBarProps {
    schoolName: string;
    timezone?: string;
    isOnline: boolean;
    pendingCount: number;
    onManualSync: () => void;
    onOpenPairing: () => void;
    isSyncing?: boolean;
}

// Split-flap clock. It owns the 1-second tick, so the rest of the bar never re-renders with it.
// Each digit is keyed by its value: only digits that actually change remount and play the flip.
const FlipClock = memo(function FlipClock({ timezone = 'Asia/Jakarta', locale = 'id' }: { timezone?: string; locale?: 'id' | 'en' }) {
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

    const text = timeFmt.format(now);

    return (
        <div className="hidden md:flex flex-col items-center gap-1.5">
            <div className="flex items-center gap-1" role="timer" aria-label={text}>
                {text.split('').map((ch, i) =>
                    /\d/.test(ch) ? (
                        <span key={i} className="rt-flap" aria-hidden="true">
                            <span key={ch}>{ch}</span>
                        </span>
                    ) : (
                        <span key={i} className="rt-colon" aria-hidden="true">:</span>
                    )
                )}
            </div>
            <span className="rt-caps text-[11px] rt-muted">{dateFmt.format(now)}</span>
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
    timezone = 'Asia/Jakarta',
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
        <header className="rt-card flex flex-wrap items-center justify-between gap-4 px-6 pt-7 pb-4 select-none">
            <div className="rt-stripes-top" aria-hidden="true" />

            {/* School Brand */}
            <div className="flex items-center gap-3.5 min-w-0">
                <div
                    className="w-14 h-14 rounded-full flex items-center justify-center shrink-0"
                    style={{
                        background: 'var(--mustard)',
                        border: '3px solid var(--ink)',
                        boxShadow: 'inset 0 0 0 3px var(--paper2), inset 0 0 0 4.5px var(--ink), 0 3px 0 rgba(58,42,31,.35)',
                    }}
                >
                    <Icon d={ICON_CAP} className="w-6 h-6" />
                </div>
                <div className="min-w-0">
                    <h1 className="rt-display text-xl md:text-2xl uppercase leading-none tracking-wide truncate">{schoolName}</h1>
                    <p className="rt-caps text-[11px] mt-1.5 rt-muted">{content.brand.kioskSubtitle}</p>
                </div>
            </div>

            <FlipClock timezone={timezone} locale={locale} />

            {/* Actions & Connection Status */}
            <div className="flex flex-wrap items-center gap-2.5">
                <div
                    role="group"
                    aria-label={content.statusBar.languageAria}
                    className="rt-plate flex items-center p-1 gap-1"
                >
                    {(['id', 'en'] as const).map((loc) => (
                        <button
                            key={loc}
                            type="button"
                            onClick={() => switchLocale(loc)}
                            aria-pressed={locale === loc}
                            className="px-2 py-1 rounded text-[11px] font-black uppercase transition cursor-pointer"
                            style={{
                                background: locale === loc ? 'var(--ink)' : 'transparent',
                                color: locale === loc ? '#FBE7A1' : 'var(--ink)',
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
                    className={`rt-btn w-11 h-11 flex items-center justify-center ${isMuted ? 'rt-b-brick' : 'rt-b-paper'}`}
                >
                    <Icon d={isMuted ? ICON_MUTED : ICON_VOLUME} />
                </button>

                <div role="status" className="rt-plate flex items-center gap-2 px-3 py-2 text-xs">
                    <span
                        className={`rt-lamp ${isOnline ? 'animate-pulse' : ''}`}
                        style={{ '--l': isOnline ? '#6FCF5A' : '#FF8A3D' } as React.CSSProperties}
                    />
                    <span>{isOnline ? content.statusBar.online : content.statusBar.offline}</span>
                </div>

                <button
                    type="button"
                    onClick={onManualSync}
                    disabled={isSyncing}
                    className={`rt-btn flex items-center gap-1.5 px-3 py-2 text-xs ${pendingCount > 0 ? 'rt-b-mustard' : 'rt-b-paper'}`}
                >
                    <Icon d={ICON_SYNC} className={`w-4 h-4 ${isSyncing ? 'animate-spin' : ''}`} />
                    <span>{pendingCount > 0 ? content.statusBar.queued(pendingCount) : content.statusBar.sync}</span>
                </button>

                <button
                    type="button"
                    onClick={onOpenPairing}
                    aria-label={content.statusBar.settingsAria}
                    title={content.statusBar.settingsAria}
                    className="rt-btn rt-b-paper w-11 h-11 flex items-center justify-center"
                >
                    <Icon d={ICON_GEAR} />
                </button>
            </div>
        </header>
    );
}
