import React, { memo, lazy, Suspense } from 'react';
import { StatusBar } from '../components/modern-dark/StatusBar';
import { ResultCard } from '../components/modern-dark/ResultCard';
import { RecentScans } from '../components/modern-dark/RecentScans';
import { OperatorPinModal } from '../components/modern-dark/OperatorPinModal';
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

const MemoStatusBar = memo(StatusBar);
const MemoResultCard = memo(ResultCard);
const MemoRecentScans = memo(RecentScans);

export function ModernDarkTheme({ terminal, appName = 'SchoolAbsen Scanner' }: { terminal: ScannerTerminalState; appName?: string }) {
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
    } = terminal;

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans select-none">
            {/* Top Kiosk Status Bar */}
            <MemoStatusBar
                schoolName={schoolInfo?.name ?? appName}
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
                            <span>Cari Siswa Manual</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setIsCountersModalOpen(true)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Rekap Per Kelas</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => handleRegisterCard(undefined)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-indigo-600/30 hover:bg-indigo-600/50 border border-indigo-500/40 text-indigo-200 text-xs font-semibold transition"
                        >
                            <span>💳</span>
                            <span>Daftar Kartu</span>
                        </button>
                    </div>

                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setIsLocked(true)}
                            title="Kunci Terminal"
                            aria-label="Kunci Terminal Operator"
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
                        <span className="text-xs font-semibold text-slate-400 px-3">Mode Terminal:</span>
                        <div className="flex items-center gap-1">
                            {(['auto', 'entry', 'exit'] as const).map((mode) => (
                                <button
                                    key={mode}
                                    type="button"
                                    onClick={() => setScanMode(mode)}
                                    className={`px-4 py-1.5 rounded-xl text-xs font-bold uppercase transition ${
                                        scanMode === mode
                                            ? 'bg-indigo-600 text-white shadow-md'
                                            : 'text-slate-400 hover:text-white hover:bg-slate-800'
                                    }`}
                                >
                                    {mode === 'auto' ? 'Otomatis' : mode === 'entry' ? 'Masuk Saja' : 'Pulang Saja'}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Result Card */}
                    <MemoResultCard
                        result={currentResult}
                        onRegisterCard={handleRegisterCard}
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
                            placeholder="Simulasi UID Kartu (misal: A1B2C3D4)..."
                            className="flex-1 bg-transparent border-none text-sm text-slate-200 placeholder-slate-500 focus:outline-none"
                        />
                        <button
                            type="submit"
                            className="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 transition"
                        >
                            Tap Kartu
                        </button>
                    </form>
                </div>

                {/* Right Column: Recent Scans Stream */}
                <div className="space-y-6">
                    <MemoRecentScans items={recentScans} />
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
