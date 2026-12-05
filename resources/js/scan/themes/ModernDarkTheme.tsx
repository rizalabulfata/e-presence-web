import React, { memo, lazy, Suspense, useEffect, useRef } from 'react';
import { StatusBar } from '../components/modern-dark/StatusBar';
import { ResultCard } from '../components/modern-dark/ResultCard';
import { RecentScans } from '../components/modern-dark/RecentScans';
import { OperatorPinModal } from '../components/modern-dark/OperatorPinModal';
import { SCAN_CONTENT, SCAN_MODE_OPTIONS, type ScanModeOption } from '../scan-content';
import type { ScannerTerminalState } from '../useScannerTerminal';

// Modals lazy-loaded for performance
const PairingModal = lazy(() => import('../components/modern-dark/PairingModal').then((m) => ({ default: m.PairingModal })));
const ManualLookupModal = lazy(() =>
    import('../components/modern-dark/ManualLookupModal').then((m) => ({ default: m.ManualLookupModal }))
);
const ClassCountersModal = lazy(() =>
    import('../components/modern-dark/ClassCountersModal').then((m) => ({ default: m.ClassCountersModal }))
);
const RegistrationModal = lazy(() =>
    import('../components/modern-dark/RegistrationModal').then((m) => ({ default: m.RegistrationModal }))
);
const EarlyDepartureModal = lazy(() =>
    import('../components/playful/EarlyDepartureModal').then((m) => ({ default: m.EarlyDepartureModal }))
);

const MemoStatusBar = memo(StatusBar);
const MemoResultCard = memo(ResultCard);
const MemoRecentScans = memo(RecentScans);

export function ModernDarkTheme({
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
        setCurrentResult,
    } = terminal;

    const dismissTimerRef = useRef<NodeJS.Timeout | null>(null);

    useEffect(() => {
        if (!currentResult) return;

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

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans select-none">
            {/* Top Kiosk Status Bar */}
            <MemoStatusBar
                schoolName={schoolInfo?.name ?? appName}
                timezone={schoolInfo?.timezone}
                isOnline={isOnline}
                pendingCount={pendingCount}
                onManualSync={handleManualSync}
                onOpenPairing={handleOpenPairing}
                isSyncing={isSyncing}
            />

            {/* Operator Quick Action Toolbar */}
            <div className="bg-slate-900/80 border-b border-slate-800/80 px-6 py-2.5">
                <div className="max-w-7xl mx-auto flex items-center justify-between">
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setIsLookupModalOpen(true)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold transition shadow-xs"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>{content.toolbar.manualLookup}</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setIsCountersModalOpen(true)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>{content.toolbar.classCounters}</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => handleRegisterCard(undefined)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-indigo-600/30 hover:bg-indigo-600/50 border border-indigo-500/40 text-indigo-200 text-xs font-semibold transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            <span>{content.toolbar.registerCard}</span>
                        </button>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setIsLocked(true)}
                            title={content.toolbar.lockTitle}
                            aria-label={content.toolbar.lockAria}
                            className="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            {/* Main Content Area */}
            <main className="flex-1 max-w-7xl w-full mx-auto p-6 md:p-8 grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                {/* Left/Center: Scan Feedback Card & Mode Selector */}
                <div className="lg:col-span-2 space-y-6">
                    {/* Scan Mode Switcher */}
                    <div className="flex items-center justify-between p-2 rounded-2xl bg-slate-900/60 border border-slate-800">
                        <span className="text-xs font-semibold text-slate-400 px-3">{content.modeSwitcher.label}</span>
                        <div className="flex items-center gap-1">
                            {modeOptions.map((m) => (
                                <button
                                    key={m.id}
                                    type="button"
                                    onClick={() => setScanMode(m.id)}
                                    className={`px-4 py-1.5 rounded-xl text-xs font-bold uppercase transition ${
                                        scanMode === m.id
                                            ? 'bg-indigo-600 text-white shadow-md'
                                            : 'text-slate-400 hover:text-white hover:bg-slate-800'
                                    }`}
                                >
                                    {m.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Result Card */}
                    <MemoResultCard
                        result={currentResult}
                        onRegisterCard={handleRegisterCard}
                        timezone={schoolInfo?.timezone}
                    />

                    {/* Manual RFID Wedge Simulator for Testing / On-screen Keyboard */}
                    <form
                        onSubmit={handleManualSubmit}
                        className="flex items-center gap-3 p-3 rounded-2xl bg-slate-900/40 border border-slate-800/80"
                    >
                        <div className="w-8 h-8 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center shrink-0">
                            <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            value={manualCardInput}
                            onChange={(e) => setManualCardInput(e.target.value)}
                            placeholder={content.manualInput.placeholder}
                            className="flex-1 bg-transparent border-none text-sm text-slate-200 placeholder-slate-500 focus:outline-none"
                        />
                        <button
                            type="submit"
                            className="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 transition"
                        >
                            {content.manualInput.submit}
                        </button>
                    </form>
                </div>

                {/* Right Column: Recent Scans Stream */}
                <div className="space-y-6">
                    <MemoRecentScans items={recentScans} timezone={schoolInfo?.timezone} />
                </div>
            </main>

            {/* Modals with Suspense */}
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

            {/* Action PIN Verification Modal */}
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

            {/* Kiosk Fullscreen Lock Screen */}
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
export default ModernDarkTheme;
