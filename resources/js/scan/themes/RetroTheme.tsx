import React, { memo, lazy, Suspense, useState, useEffect, useRef } from 'react';
import { StatusBar } from '../components/retro/StatusBar';
import { ResultCard } from '../components/retro/ResultCard';
import { RecentScans } from '../components/retro/RecentScans';
import { OperatorPinModal } from '../components/retro/OperatorPinModal';
import { Icon, ICON, RoboAbsen, StarBurst } from '../components/retro/retro';
import type { Mood } from '../components/retro/retro';
import type { ScannerTerminalState } from '../useScannerTerminal';

// Modals lazy-loaded for performance
const PairingModal = lazy(() => import('../components/retro/PairingModal').then((m) => ({ default: m.PairingModal })));
const ManualLookupModal = lazy(() =>
    import('../components/retro/ManualLookupModal').then((m) => ({ default: m.ManualLookupModal }))
);
const ClassCountersModal = lazy(() =>
    import('../components/retro/ClassCountersModal').then((m) => ({ default: m.ClassCountersModal }))
);
const RegistrationModal = lazy(() =>
    import('../components/retro/RegistrationModal').then((m) => ({ default: m.RegistrationModal }))
);

const MemoStatusBar = memo(StatusBar);
const MemoResultCard = memo(ResultCard);
const MemoRecentScans = memo(RecentScans);

const MOOD_BY_STATUS: Record<string, Mood> = {
    present: 'happy',
    checkout: 'happy',
    holiday_ignored: 'happy',
    late: 'worried',
    duplicate_ignored: 'worried',
    card_suspended: 'worried',
    card_blocked: 'sad',
    unknown_identifier: 'sad',
};

const TELEGRAM_BY_STATUS: Record<string, string> = {
    present: 'Selamat datang! Presensi tercatat.',
    checkout: 'Selamat jalan, sampai jumpa besok!',
    late: 'Agak terlambat. Besok lebih pagi, ya!',
    duplicate_ignored: 'Sudah tercatat. Tidak perlu tap lagi.',
    card_suspended: 'Perhatian: kartu sedang ditangguhkan.',
    card_blocked: 'Berhenti! Kartu ini diblokir.',
    unknown_identifier: 'Kartu belum dikenal. Hubungi operator.',
    holiday_ignored: 'Hari ini libur. Selamat beristirahat!',
};

const SUCCESS_STATUSES = new Set(['present', 'checkout']);

const MODES = [
    { id: 'auto', label: 'Otomatis', press: '#E3A82B' },
    { id: 'entry', label: 'Masuk Saja', press: '#8FC48A' },
    { id: 'exit', label: 'Pulang Saja', press: '#8DBBD3' },
] as const;

export function RetroTheme({ terminal, appName = 'SchoolAbsen Scanner' }: { terminal: ScannerTerminalState; appName?: string }) {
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
        setCurrentResult,
    } = terminal;

    const [resultTick, setResultTick] = useState(0);
    const dismissTimerRef = useRef<NodeJS.Timeout | null>(null);

    useEffect(() => {
        if (!currentResult) return;

        setResultTick((t) => t + 1);

        if (dismissTimerRef.current) {
            clearTimeout(dismissTimerRef.current);
        }

        const dismissAfterMs =
            currentResult.status === 'present' || currentResult.status === 'checkout'
                ? 6000
                : currentResult.status === 'duplicate_ignored'
                ? 4000
                : 9000;

        dismissTimerRef.current = setTimeout(() => {
            setCurrentResult(null);
        }, dismissAfterMs);

        return () => {
            if (dismissTimerRef.current) clearTimeout(dismissTimerRef.current);
        };
    }, [currentResult, setCurrentResult]);

    const status = currentResult?.status as string | undefined;
    const mood: Mood = (status && MOOD_BY_STATUS[status]) || 'idle';
    const telegram = (status && TELEGRAM_BY_STATUS[status]) || 'Tempelkan kartu Anda pada sensor.';

    return (
        <div className="rt-root relative min-h-screen flex flex-col select-none">
            {/* Decorative background: one slowly turning sunburst (transform-only) */}
            <div className="rt-deco" aria-hidden="true">
                <span className="rt-sunburst" />
            </div>

            <div className="relative z-10 flex flex-col flex-1">
                {/* Top Kiosk Status Bar */}
                <div className="px-4 pt-4 md:px-8 md:pt-6">
                    <div className="max-w-7xl mx-auto">
                        <MemoStatusBar
                            schoolName={schoolInfo?.name ?? appName}
                            isOnline={isOnline}
                            pendingCount={pendingCount}
                            onManualSync={handleManualSync}
                            onOpenPairing={handleOpenPairing}
                            isSyncing={isSyncing}
                        />
                    </div>
                </div>

                {/* Operator Quick Action Toolbar */}
                <nav aria-label="Aksi operator" className="px-4 md:px-8 pt-6">
                    <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setIsLookupModalOpen(true)}
                                className="rt-btn rt-b-teal flex items-center gap-2 px-4 py-2 text-xs"
                            >
                                <Icon d={ICON.search} />
                                <span>Cari Siswa Manual</span>
                            </button>

                            <button
                                type="button"
                                onClick={() => setIsCountersModalOpen(true)}
                                className="rt-btn rt-b-blue flex items-center gap-2 px-4 py-2 text-xs"
                            >
                                <Icon d={ICON.chart} />
                                <span>Rekap Per Kelas</span>
                            </button>

                            <button
                                type="button"
                                onClick={() => handleRegisterCard(undefined)}
                                className="rt-btn rt-b-mustard flex items-center gap-2 px-4 py-2 text-xs"
                            >
                                <Icon d={ICON.card} />
                                <span>Daftar Kartu</span>
                            </button>
                        </div>

                        <button
                            type="button"
                            onClick={() => setIsLocked(true)}
                            aria-label="Kunci Terminal"
                            title="Kunci Terminal"
                            className="rt-btn rt-b-brick flex items-center gap-2 px-4 py-2 text-xs"
                        >
                            <Icon d={ICON.lock} />
                            <span>Kunci</span>
                        </button>
                    </div>
                </nav>

                {/* Main Content Area */}
                <main className="flex-1 max-w-7xl w-full mx-auto p-4 md:px-8 md:py-7 grid grid-cols-1 lg:grid-cols-3 gap-7 lg:gap-9 items-start">
                    {/* Left/Center: Robot, mode selector, scan feedback */}
                    <div className="lg:col-span-2 space-y-7 min-w-0">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            {/* Robot + telegram strip */}
                            <div className="flex items-center gap-4 min-w-0">
                                <RoboAbsen mood={mood} />
                                <p className="rt-telegram px-5 py-3 text-xs md:text-sm" role="status" aria-live="polite">
                                    <span className="rt-caps block text-[9px] rt-muted mb-1">★ Telegram Kiosk ★</span>
                                    <span key={telegram} className="rt-type">{telegram}</span>
                                </p>
                            </div>

                            {/* Scan Mode: radio-preset push keys */}
                            <div
                                role="group"
                                aria-label="Mode terminal"
                                className="rt-plate flex items-center gap-2 p-2 self-start sm:self-center"
                            >
                                {MODES.map((m) => {
                                    const active = scanMode === m.id;
                                    return (
                                        <button
                                            key={m.id}
                                            type="button"
                                            aria-pressed={active}
                                            onClick={() => setScanMode(m.id)}
                                            className="rt-btn rt-b-paper rt-key flex items-center gap-2 px-3 py-1.5 text-[11px]"
                                            style={{ '--press': m.press } as React.CSSProperties}
                                        >
                                            <span
                                                className="rt-lamp rt-lamp-sm"
                                                style={{ '--l': active ? '#FFC53D' : '#8A7762' } as React.CSSProperties}
                                            />
                                            {m.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Result ticket: re-keyed so the drop + stamp animations play on every tap */}
                        <div className="relative">
                            <div key={resultTick} className={resultTick > 0 ? 'rt-drop' : ''}>
                                <MemoResultCard result={currentResult} onRegisterCard={handleRegisterCard} />
                            </div>
                            {status && SUCCESS_STATUSES.has(status) && <StarBurst key={resultTick} />}
                        </div>

                        {/* Manual RFID Wedge Simulator for Testing / On-screen Keyboard */}
                        <form
                            onSubmit={handleManualSubmit}
                            className="flex items-center gap-3 p-3"
                            style={{
                                background: 'var(--paper3)',
                                border: '2.5px dashed var(--ink)',
                                borderRadius: 10,
                            }}
                        >
                            <div
                                className="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                                style={{
                                    background: 'var(--mustard)',
                                    border: '2px solid var(--ink)',
                                    boxShadow: 'inset 0 0 0 2px var(--paper3)',
                                }}
                            >
                                <Icon d={ICON.card} className="w-5 h-5" />
                            </div>
                            <input
                                type="text"
                                value={manualCardInput}
                                onChange={(e) => setManualCardInput(e.target.value)}
                                placeholder="Simulasi UID kartu (misal: A1B2C3D4)"
                                aria-label="Simulasi UID kartu"
                                autoComplete="off"
                                spellCheck={false}
                                className="rt-input flex-1 min-w-0 rt-mono"
                            />
                            <button type="submit" className="rt-btn rt-b-mustard px-4 py-2 text-xs">
                                Tap Kartu
                            </button>
                        </form>
                    </div>

                    {/* Right Column: Recent Scans receipt */}
                    <aside className="lg:sticky lg:top-6 min-w-0">
                        <MemoRecentScans items={recentScans} />
                    </aside>
                </main>

                {/* Footer: 70s stripes + tagline */}
                <footer className="mt-4">
                    <div className="rt-stripes" />
                    <p className="rt-caps text-center text-[10px] py-2.5 rt-muted" style={{ background: 'var(--paper2)' }}>
                        ★ {schoolInfo?.name ?? appName} ★ Sistem Presensi Kartu RFID ★
                    </p>
                </footer>
            </div>

            {/* Lazy-loaded modals: only fetched & mounted when opened */}
            <Suspense fallback={null}>
                {isPairingOpen && (
                    <PairingModal isOpen onClose={() => setIsPairingOpen(false)} onPaired={reloadState} />
                )}

                {isLookupModalOpen && (
                    <ManualLookupModal
                        isOpen
                        onClose={() => setIsLookupModalOpen(false)}
                        onSelectPerson={handleSelectManualPerson}
                    />
                )}

                {isCountersModalOpen && <ClassCountersModal isOpen onClose={() => setIsCountersModalOpen(false)} />}

                {isRegisterModalOpen && (
                    <RegistrationModal
                        isOpen
                        initialRawUid={registerRawUid}
                        onClose={() => {
                            setIsRegisterModalOpen(false);
                            setRegisterRawUid(null);
                        }}
                        onSuccess={reloadState}
                    />
                )}
            </Suspense>

            {/* Action PIN Verification Modal */}
            {isPinModalOpen && (
                <OperatorPinModal
                    isOpen
                    onClose={() => {
                        setIsPinModalOpen(false);
                        pendingManualPerson && handleSelectManualPerson(pendingManualPerson);
                    }}
                    onSuccess={() => {
                        setIsPinModalOpen(false);
                        if (pendingManualPerson) {
                            executeManualMark(pendingManualPerson);
                        }
                    }}
                />
            )}

            {/* Kiosk Fullscreen Lock Screen */}
            {isLocked && (
                <OperatorPinModal
                    isOpen
                    isLockScreen={true}
                    onSuccess={() => {
                        setIsLocked(false);
                        resetInactivityTimer();
                    }}
                />
            )}
        </div>
    );
}
