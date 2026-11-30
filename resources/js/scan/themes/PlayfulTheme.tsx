import React, { memo, lazy, Suspense, useState, useEffect, useRef } from 'react';
import { StatusBar } from '../components/playful/StatusBar';
import { ResultCard } from '../components/playful/ResultCard';
import { RecentScans } from '../components/playful/RecentScans';
import { OperatorPinModal } from '../components/playful/OperatorPinModal';
import {
    SCAN_CONTENT,
    SCAN_MODE_OPTIONS,
    getGreetingBubble,
    type ScanModeOption,
} from '../scan-content';
import type { ScannerTerminalState } from '../useScannerTerminal';
import type { EvaluationResult } from '../types';

// Heavy / rarely-opened modals are split out of the initial bundle.
const PairingModal = lazy(() => import('../components/playful/PairingModal').then((m) => ({ default: m.PairingModal })));
const ManualLookupModal = lazy(() =>
    import('../components/playful/ManualLookupModal').then((m) => ({ default: m.ManualLookupModal }))
);
const ClassCountersModal = lazy(() =>
    import('../components/playful/ClassCountersModal').then((m) => ({ default: m.ClassCountersModal }))
);
const RegistrationModal = lazy(() =>
    import('../components/playful/RegistrationModal').then((m) => ({ default: m.RegistrationModal }))
);
const EarlyDepartureModal = lazy(() =>
    import('../components/playful/EarlyDepartureModal').then((m) => ({ default: m.EarlyDepartureModal }))
);

const MemoStatusBar = memo(StatusBar);
const MemoResultCard = memo(ResultCard);
const MemoRecentScans = memo(RecentScans);

const CSS = `
.sc-root{
  --ink:#1F1633; --cream:#FFF4DC; --sun:#FFD23F; --sky:#4CC9F0; --pink:#FF6B9D; --mint:#3DDC97; --grape:#7C5CFF; --tang:#FF8A3D;
  font-family: ui-rounded,"SF Pro Rounded","Nunito","Varela Round","Trebuchet MS",system-ui,sans-serif;
  background-color:var(--cream);
  background-image:radial-gradient(rgba(31,22,51,.10) 1.5px,transparent 1.5px);
  background-size:22px 22px;
  color:var(--ink);
}
.sc-btn{
  border:3px solid var(--ink); border-radius:1rem; box-shadow:0 4px 0 var(--ink);
  font-weight:800; min-height:44px; cursor:pointer;
  transition:transform .09s ease, box-shadow .09s ease;
}
.sc-btn:hover{transform:translateY(-2px); box-shadow:0 6px 0 var(--ink)}
.sc-btn:active{transform:translateY(4px); box-shadow:0 0 0 var(--ink)}
.sc-btn:focus-visible,.sc-input:focus-visible{outline:3px solid var(--grape); outline-offset:3px}
.sc-panel{border:3px solid var(--ink); border-radius:1.5rem; box-shadow:6px 6px 0 var(--ink); overflow:hidden; background:#0b0f1c}
.sc-sticker{
  border:3px solid var(--ink); border-radius:.9rem; background:#fff; box-shadow:3px 3px 0 var(--ink);
  font-weight:800; letter-spacing:.02em;
}

/* Background drifters */
.sc-deco{position:fixed; inset:0; overflow:hidden; pointer-events:none; contain:strict; z-index:0}
.sc-cloud{position:absolute; left:0; width:150px; height:46px; background:#fff; border:3px solid var(--ink); border-radius:999px; opacity:.9; will-change:transform; animation:sc-drift linear infinite}
.sc-cloud::before,.sc-cloud::after{content:""; position:absolute; background:#fff; border:3px solid var(--ink); border-bottom:0; border-radius:999px 999px 0 0}
.sc-cloud::before{left:22px; top:-26px; width:56px; height:34px}
.sc-cloud::after{left:64px; top:-36px; width:48px; height:44px}
.sc-star{position:absolute; width:18px; height:18px; background:var(--sun); border:3px solid var(--ink); border-radius:5px; animation:sc-spin 9s linear infinite; will-change:transform}
@keyframes sc-drift{from{transform:translate3d(-220px,0,0)}to{transform:translate3d(calc(100vw + 220px),0,0)}}
@keyframes sc-spin{to{transform:rotate(405deg)}}

/* Mascot */
.sc-bob{animation:sc-bob 2.6s ease-in-out infinite; transform-origin:50% 100%}
.sc-blink{transform-box:fill-box; transform-origin:center; animation:sc-blink 4.2s infinite}
.sc-wave{animation:sc-wave 1.8s ease-in-out infinite}
.sc-wave:nth-child(2){animation-delay:.3s}
@keyframes sc-bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
@keyframes sc-blink{0%,94%,100%{transform:scaleY(1)}97%{transform:scaleY(.1)}}
@keyframes sc-wave{0%,100%{opacity:.25}50%{opacity:1}}
.sc-jump{animation:sc-jump .5s cubic-bezier(.3,1.6,.5,1)}
@keyframes sc-jump{0%{transform:translateY(0) scale(1)}35%{transform:translateY(-16px) scale(1.06,.94)}100%{transform:translateY(0) scale(1)}}

/* Result pop + confetti */
.sc-pop{animation:sc-pop .42s cubic-bezier(.2,1.5,.4,1) both}
@keyframes sc-pop{0%{opacity:0; transform:scale(.88) rotate(-1.2deg)}100%{opacity:1; transform:none}}
.sc-confetti{position:absolute; left:50%; top:38%; width:0; height:0; pointer-events:none; z-index:5}
.sc-confetti i{position:absolute; width:10px; height:14px; border:2px solid var(--ink); border-radius:3px; background:var(--c); animation:sc-burst .95s cubic-bezier(.1,.7,.3,1) forwards; will-change:transform,opacity}
@keyframes sc-burst{0%{opacity:1; transform:translate3d(0,0,0) rotate(0)}100%{opacity:0; transform:translate3d(var(--x),var(--y),0) rotate(var(--r))}}

/* Speech bubble */
.sc-bubble{position:relative}
.sc-bubble::before{content:""; position:absolute; left:-9px; top:50%; width:14px; height:14px; background:#fff; border-left:3px solid var(--ink); border-bottom:3px solid var(--ink); transform:translateY(-50%) rotate(45deg)}
@media (max-width:639px){.sc-bubble::before{display:none}}

@media (prefers-reduced-motion:reduce){
  .sc-cloud,.sc-star,.sc-bob,.sc-blink,.sc-wave,.sc-jump,.sc-pop,.sc-confetti i{animation:none!important}
  .sc-btn{transition:none}
}
`;

type Mood = 'idle' | 'happy' | 'hurry' | 'bye' | 'puzzled' | 'alert';

const MOOD_BY_STATUS: Record<string, Mood> = {
    present: 'happy',
    late: 'hurry',
    checkout: 'bye',
    duplicate_ignored: 'idle',
    unknown_identifier: 'puzzled',
    card_suspended: 'alert',
    card_blocked: 'alert',
    card_unassigned: 'puzzled',
    holiday_ignored: 'idle',
};

const BUBBLE_BY_STATUS: Record<string, string> = {
    present: 'Semangat belajar hari ini! 🌟',
    late: 'Yuk cepat masuk kelas ya! 🏃',
    checkout: 'Hati-hati di jalan, sampai jumpa! 👋',
    duplicate_ignored: 'Presensi kamu sudah tercatat kok! 👍',
    unknown_identifier: 'Kartu belum terdaftar, yuk daftarkan! 🏷️',
    card_suspended: 'Kartu ditangguhkan, lapor ke TU ya! ⚠️',
    card_blocked: 'Kartu diblokir, segera hubungi TU! 🛑',
    card_unassigned: 'Kartu kosong, daftarkan dulu yuk! ✨',
    holiday_ignored: 'Hari ini libur, selamat beristirahat! 🏖️',
};

function Mascot({ mood, jumping }: { mood: Mood; jumping: boolean }) {
    const isAlert = mood === 'alert';
    const isHappy = mood === 'happy';
    const isHurry = mood === 'hurry';
    const isBye = mood === 'bye';
    const isPuzzled = mood === 'puzzled';

    const bodyFill = isAlert ? 'var(--pink)' : isHurry ? 'var(--tang)' : 'var(--sun)';

    return (
        <svg
            viewBox="0 0 160 160"
            className={`w-32 h-32 md:w-40 md:h-40 drop-shadow-[0_6px_0_rgba(31,22,51,1)] ${
                jumping ? 'sc-jump' : 'sc-bob'
            }`}
            aria-hidden="true"
        >
            <path d="M40 50 L20 18 L58 36 Z" fill={bodyFill} stroke="var(--ink)" strokeWidth="4" strokeLinejoin="round" />
            <path d="M36 44 L26 26 L48 36 Z" fill="var(--pink)" opacity="0.6" />
            <path d="M120 50 L140 18 L102 36 Z" fill={bodyFill} stroke="var(--ink)" strokeWidth="4" strokeLinejoin="round" />
            <path d="M124 44 L134 26 L112 36 Z" fill="var(--pink)" opacity="0.6" />
            <rect x="24" y="32" width="112" height="110" rx="42" fill={bodyFill} stroke="var(--ink)" strokeWidth="4" />
            <ellipse cx="80" cy="100" rx="36" ry="30" fill="#fff" opacity="0.85" />
            <ellipse cx="36" cy="88" rx="8" ry="5" fill="var(--pink)" opacity="0.85" />
            <ellipse cx="124" cy="88" rx="8" ry="5" fill="var(--pink)" opacity="0.85" />

            <g className="sc-blink">
                {isHappy ? (
                    <>
                        <path d="M48 76 Q58 64 68 76" fill="none" stroke="var(--ink)" strokeWidth="4.5" strokeLinecap="round" />
                        <path d="M92 76 Q102 64 112 76" fill="none" stroke="var(--ink)" strokeWidth="4.5" strokeLinecap="round" />
                    </>
                ) : isPuzzled ? (
                    <>
                        <circle cx="58" cy="74" r="8" fill="var(--ink)" />
                        <circle cx="60" cy="72" r="2.5" fill="#fff" />
                        <circle cx="102" cy="72" r="5" fill="var(--ink)" />
                        <path d="M94 62 Q102 58 110 62" fill="none" stroke="var(--ink)" strokeWidth="3.5" strokeLinecap="round" />
                    </>
                ) : isAlert ? (
                    <>
                        <path d="M50 68 L66 78 M66 68 L50 78" stroke="var(--ink)" strokeWidth="4.5" strokeLinecap="round" />
                        <path d="M94 68 L110 78 M110 68 L94 78" stroke="var(--ink)" strokeWidth="4.5" strokeLinecap="round" />
                    </>
                ) : (
                    <>
                        <circle cx="58" cy="74" r="7" fill="var(--ink)" />
                        <circle cx="60" cy="72" r="2.5" fill="#fff" />
                        <circle cx="102" cy="74" r="7" fill="var(--ink)" />
                        <circle cx="104" cy="72" r="2.5" fill="#fff" />
                    </>
                )}
            </g>

            <polygon points="80,84 75,90 85,90" fill="var(--ink)" />

            {isHappy || isBye ? (
                <path d="M70 94 Q80 108 90 94" fill="var(--pink)" stroke="var(--ink)" strokeWidth="3.5" strokeLinecap="round" />
            ) : isHurry ? (
                <ellipse cx="80" cy="98" rx="6" ry="8" fill="var(--ink)" />
            ) : isAlert ? (
                <path d="M72 100 Q80 94 88 100" fill="none" stroke="var(--ink)" strokeWidth="3.5" strokeLinecap="round" />
            ) : (
                <path d="M73 95 Q80 101 87 95" fill="none" stroke="var(--ink)" strokeWidth="3.5" strokeLinecap="round" />
            )}

            {isBye && (
                <g className="sc-wave" style={{ transformOrigin: '28px 110px' }}>
                    <circle cx="20" cy="104" r="10" fill={bodyFill} stroke="var(--ink)" strokeWidth="3.5" />
                </g>
            )}
        </svg>
    );
}

const CONFETTI_PIECES = [
    { x: '-90px', y: '-80px', r: '140deg', c: 'var(--sun)', d: '0ms' },
    { x: '80px', y: '-95px', r: '-190deg', c: 'var(--sky)', d: '40ms' },
    { x: '-120px', y: '-30px', r: '240deg', c: 'var(--pink)', d: '80ms' },
    { x: '110px', y: '-20px', r: '-160deg', c: 'var(--mint)', d: '30ms' },
    { x: '-60px', y: '-120px', r: '280deg', c: 'var(--grape)', d: '60ms' },
    { x: '60px', y: '-130px', r: '-260deg', c: 'var(--tang)', d: '20ms' },
    { x: '-30px', y: '-140px', r: '180deg', c: 'var(--sun)', d: '100ms' },
    { x: '30px', y: '-145px', r: '-210deg', c: 'var(--sky)', d: '70ms' },
];

function Confetti({ burstKey }: { burstKey: number }) {
    if (!burstKey) return null;
    return (
        <div key={burstKey} className="sc-confetti" aria-hidden="true">
            {CONFETTI_PIECES.map((p, i) => (
                <i
                    key={i}
                    style={
                        {
                            '--x': p.x,
                            '--y': p.y,
                            '--r': p.r,
                            '--c': p.c,
                            animationDelay: p.d,
                        } as React.CSSProperties
                    }
                />
            ))}
        </div>
    );
}

function Icon({ d }: { d: string }) {
    return (
        <svg className="w-5 h-5 shrink-0" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d={d} />
        </svg>
    );
}

const ICON_SEARCH = 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z';
const ICON_CHART = 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z';
const ICON_CARD = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
const ICON_LOCK = 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z';

export function PlayfulTheme({
    terminal,
    appName = 'SchoolAbsen Scanner',
    content = SCAN_CONTENT,
    modeOptions = SCAN_MODE_OPTIONS,
}: {
    terminal: ScannerTerminalState;
    appName?: string;
    content?: typeof SCAN_CONTENT;
    modeOptions?: ScanModeOption[];
}) {
    const {
        schoolInfo,
        currentResult,
        recentScans,
        isOnline,
        pendingCount,
        isPairingOpen,
        isSyncing,
        manualCardInput,
        scanMode,
        isLocked,
        isPinModalOpen,
        isLookupModalOpen,
        isCountersModalOpen,
        isRegisterModalOpen,
        registerRawUid,
        pendingManualPerson,
        isEarlyModalOpen,
        earlyPerson,
        earlyMinutes,
        earlyCheckoutStart,
        setIsEarlyModalOpen,
        submitEarlyReason,
        cancelEarlyCheckout,
        setIsPairingOpen,
        setIsPinModalOpen,
        setIsLookupModalOpen,
        setIsCountersModalOpen,
        setIsRegisterModalOpen,
        setRegisterRawUid,
        setIsLocked,
        setManualCardInput,
        setScanMode,
        handleManualSubmit,
        handleManualSync,
        handleSelectManualPerson,
        executeManualMark,
        handleOpenPairing,
        handleRegisterCard,
        reloadState,
        resetInactivityTimer,
    } = terminal;

    const [confettiBurst, setConfettiBurst] = useState(0);
    const [mascotJump, setMascotJump] = useState(false);
    const dismissTimerRef = useRef<NodeJS.Timeout | null>(null);

    // Trigger animation & confetti when scan result changes
    useEffect(() => {
        if (!currentResult) return;

        if (dismissTimerRef.current) {
            clearTimeout(dismissTimerRef.current);
        }

        setMascotJump(true);
        const t1 = setTimeout(() => setMascotJump(false), 550);

        if (currentResult.status === 'present' || currentResult.status === 'checkout') {
            setConfettiBurst(Date.now());
        }

        const dismissAfterMs =
            currentResult.status === 'present' || currentResult.status === 'checkout'
                ? 6000
                : currentResult.status === 'duplicate_ignored'
                ? 4000
                : 9000;

        dismissTimerRef.current = setTimeout(() => {
            terminal.setCurrentResult(null);
        }, dismissAfterMs);

        return () => {
            clearTimeout(t1);
            if (dismissTimerRef.current) clearTimeout(dismissTimerRef.current);
        };
    }, [currentResult]);

    const status = currentResult?.status as string | undefined;
    const mood: Mood = (status && MOOD_BY_STATUS[status]) || 'idle';
    const bubbleText = getGreetingBubble(currentResult);

    return (
        <div className="sc-root relative min-h-screen flex flex-col select-none">
            <style>{CSS}</style>

            {/* Decorative background: 3 clouds + 3 stars, transform-only animation */}
            <div className="sc-deco" aria-hidden="true">
                <span className="sc-cloud" style={{ top: '14%', animationDuration: '70s' }} />
                <span className="sc-cloud" style={{ top: '52%', animationDuration: '95s', animationDelay: '-40s', transform: 'scale(.8)' }} />
                <span className="sc-cloud" style={{ top: '82%', animationDuration: '80s', animationDelay: '-15s' }} />
                <span className="sc-star" style={{ top: '22%', left: '8%' }} />
                <span className="sc-star" style={{ top: '68%', left: '92%', animationDelay: '-3s', background: 'var(--pink)' }} />
                <span className="sc-star" style={{ top: '40%', left: '97%', animationDelay: '-6s', background: 'var(--sky)' }} />
            </div>

            <div className="relative z-10 flex flex-col flex-1">
                {/* Top Kiosk Status Bar */}
                <div className="px-4 pt-4 md:px-8 md:pt-6">
                    <div className="sc-panel max-w-7xl mx-auto">
                        <MemoStatusBar
                            schoolName={schoolInfo?.name ?? appName}
                            timezone={schoolInfo?.timezone}
                            isOnline={isOnline}
                            pendingCount={pendingCount}
                            onManualSync={handleManualSync}
                            onOpenPairing={handleOpenPairing}
                            isSyncing={isSyncing}
                        />
                    </div>
                </div>

                {/* Operator Quick Action Toolbar */}
                <nav aria-label="Aksi operator" className="px-4 md:px-8 pt-5">
                    <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setIsLookupModalOpen(true)}
                                className="sc-btn flex items-center gap-2 px-4 py-2 text-sm text-white"
                                style={{ background: 'var(--grape)' }}
                            >
                                <Icon d={ICON_SEARCH} />
                                <span>{content.toolbar.manualLookup}</span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setIsCountersModalOpen(true)}
                                className="sc-btn flex items-center gap-2 px-4 py-2 text-sm"
                                style={{ background: 'var(--sky)' }}
                            >
                                <Icon d={ICON_CHART} />
                                <span>{content.toolbar.classCounters}</span>
                            </button>

                            <button
                                type="button"
                                onClick={() => handleRegisterCard(undefined)}
                                className="sc-btn flex items-center gap-2 px-4 py-2 text-sm"
                                style={{ background: 'var(--mint)' }}
                            >
                                <Icon d={ICON_CARD} />
                                <span>{content.toolbar.registerCard}</span>
                            </button>
                        </div>

                        <button
                            type="button"
                            onClick={() => setIsLocked(true)}
                            title="Kunci Terminal"
                            aria-label="Kunci Terminal Operator"
                            className="sc-btn p-2.5"
                            style={{ background: '#fff' }}
                        >
                            <Icon d={ICON_LOCK} />
                        </button>
                    </div>
                </nav>

                {/* Main Kiosk Stage */}
                <main className="flex-1 max-w-7xl w-full mx-auto px-4 md:px-8 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <section aria-label="Area presensi" className="lg:col-span-8 flex flex-col gap-6">
                        {/* Terminal Mode Switcher */}
                        <div className="sc-sticker p-2.5 flex flex-wrap items-center justify-between gap-2">
                            <span className="text-xs font-black uppercase tracking-wider px-2 text-[#574375]">{content.modeSwitcher.label}</span>
                            <div className="flex items-center gap-1.5" role="radiogroup" aria-label="Pilih mode presensi">
                                {modeOptions.map((opt) => {
                                    const col =
                                        opt.id === 'entry'
                                            ? 'var(--mint)'
                                            : opt.id === 'exit'
                                            ? 'var(--tang)'
                                            : 'var(--sun)';
                                    const active = scanMode === opt.id;
                                    return (
                                        <button
                                            key={opt.id}
                                            type="button"
                                            role="radio"
                                            aria-checked={active}
                                            onClick={() => setScanMode(opt.id)}
                                            className="sc-btn px-4 py-1.5 text-xs font-black uppercase flex items-center gap-1.5"
                                            style={{
                                                background: active ? col : '#fff',
                                                boxShadow: active ? '0 2px 0 var(--ink)' : '0 3px 0 var(--ink)',
                                                transform: active ? 'translateY(2px)' : undefined,
                                            }}
                                        >
                                            <span aria-hidden="true">{opt.icon}</span>
                                            <span>{opt.label}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Scanner Greeting Stage: Mascot + Result */}
                        <div className="relative">
                            <Confetti burstKey={confettiBurst} />

                            {!currentResult ? (
                                <div className="sc-panel p-6 md:p-10 flex flex-col sm:flex-row items-center gap-6 justify-center" style={{ background: '#fff' }}>
                                    <Mascot mood={mood} jumping={mascotJump} />

                                    <div className="flex flex-col items-center sm:items-start text-center sm:text-left max-w-md">
                                        <div className="sc-bubble sc-sticker px-4 py-2.5 mb-3 text-sm md:text-base font-black" style={{ background: 'var(--cream)' }}>
                                            {bubbleText}
                                        </div>
                                        <h1 className="text-2xl md:text-4xl font-black tracking-tight" style={{ color: 'var(--ink)' }}>
                                            {content.idle.title}
                                        </h1>
                                        <p className="mt-1 text-xs md:text-sm font-bold text-[#574375]">
                                            {content.idle.subtitle}
                                        </p>
                                        <div className="mt-4 flex items-center gap-2">
                                            <span className="inline-flex w-3 h-3 rounded-full bg-emerald-500 animate-ping" />
                                            <span className="text-xs font-black uppercase tracking-wider text-emerald-800">{content.idle.sensorReady}</span>
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                <div className="sc-pop flex flex-col gap-4">
                                    <div className="flex items-center gap-3 px-2">
                                        <Mascot mood={mood} jumping={mascotJump} />
                                        <div className="sc-bubble sc-sticker px-4 py-2 text-sm font-black flex-1" style={{ background: 'var(--cream)' }}>
                                            {bubbleText}
                                        </div>
                                    </div>
                                    <div className="sc-panel">
                                        <MemoResultCard
                                            result={currentResult}
                                            onRegisterCard={handleRegisterCard}
                                            timezone={schoolInfo?.timezone}
                                        />
                                    </div>
                                </div>
                            )}
                        </div>

                        {/* Manual RFID Wedge Simulator for Testing */}
                        <form
                            onSubmit={handleManualSubmit}
                            className="sc-sticker p-2.5 flex items-center gap-2.5"
                        >
                            <span className="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 font-black text-base" style={{ background: 'var(--sun)', border: '2px solid var(--ink)' }}>
                                💳
                            </span>
                            <input
                                type="text"
                                value={manualCardInput}
                                onChange={(e) => setManualCardInput(e.target.value)}
                                placeholder={content.manualInput.placeholder}
                                className="sc-input flex-1 bg-transparent border-0 px-2 text-xs md:text-sm font-bold text-[#1F1633] placeholder:text-[#8D7B9F] focus:outline-none"
                            />
                            <button
                                type="submit"
                                className="sc-btn px-4 py-2 text-xs font-black text-white"
                                style={{ background: 'var(--grape)' }}
                            >
                                {content.manualInput.submit}
                            </button>
                        </form>
                    </section>

                    {/* Right Column: Recent Scans Stream */}
                    <aside aria-label="Riwayat scan terbaru" className="lg:col-span-4">
                        <div className="sc-panel">
                            <MemoRecentScans items={recentScans} timezone={schoolInfo?.timezone} />
                        </div>
                    </aside>
                </main>
            </div>

            {/* Modals wrapped in Suspense */}
            <Suspense fallback={null}>
                {isPairingOpen && (
                    <PairingModal
                        isOpen={isPairingOpen}
                        onClose={() => setIsPairingOpen(false)}
                        onPaired={reloadState}
                    />
                )}

                {isLookupModalOpen && (
                    <ManualLookupModal
                        isOpen={isLookupModalOpen}
                        onClose={() => setIsLookupModalOpen(false)}
                        onSelectPerson={handleSelectManualPerson}
                    />
                )}

                {isCountersModalOpen && (
                    <ClassCountersModal
                        isOpen={isCountersModalOpen}
                        onClose={() => setIsCountersModalOpen(false)}
                    />
                )}

                {isRegisterModalOpen && (
                    <RegistrationModal
                        isOpen={isRegisterModalOpen}
                        initialRawUid={registerRawUid}
                        onClose={() => {
                            setIsRegisterModalOpen(false);
                            setRegisterRawUid(null);
                        }}
                        onSuccess={reloadState}
                    />
                )}

                {isEarlyModalOpen && (
                    <EarlyDepartureModal
                        isOpen={isEarlyModalOpen}
                        person={earlyPerson}
                        earlyMinutes={earlyMinutes}
                        checkoutStart={earlyCheckoutStart ?? '14:00'}
                        timezone={schoolInfo?.timezone}
                        onClose={cancelEarlyCheckout}
                        onSubmit={submitEarlyReason}
                    />
                )}
            </Suspense>

            {/* Operator PIN modals */}
            <OperatorPinModal
                isOpen={isPinModalOpen}
                onClose={() => {
                    setIsPinModalOpen(false);
                    terminal.pendingManualPerson = null;
                }}
                onSuccess={() => {
                    setIsPinModalOpen(false);
                    if (pendingManualPerson) {
                        executeManualMark(pendingManualPerson);
                    }
                }}
            />

            <OperatorPinModal
                isOpen={isLocked}
                isLockScreen={true}
                onSuccess={() => {
                    setIsLocked(false);
                    resetInactivityTimer();
                }}
            />
        </div>
    );
}
export default PlayfulTheme;
