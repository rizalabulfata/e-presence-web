import React, { useEffect, useState, useCallback, useRef } from 'react';
import { db, getMeta, requestPersistentStorageInfo } from '../db';
import { computeClientHmac } from '../crypto';
import { evaluateScan, evaluateManualMark } from '../rule-engine';
import { syncService } from '../sync-service';
import { useRfidWedgeScanner } from '../scanner-hook';
import { StatusBar } from '../components/StatusBar';
import { ResultCard } from '../components/ResultCard';
import { RecentScans } from '../components/RecentScans';
import { PairingModal } from '../components/PairingModal';
import { OperatorPinModal } from '../components/OperatorPinModal';
import { ManualLookupModal } from '../components/ManualLookupModal';
import { ClassCountersModal } from '../components/ClassCountersModal';
import { RegistrationModal } from '../components/RegistrationModal';
import type { EvaluationResult, OutboxRecord, PersonRecord, SchoolInfo } from '../types';

interface ScannerProps {
    appName?: string;
    mode?: string;
    deviceStatus?: string;
}

export default function Scanner({ appName = 'SchoolAbsen Scanner' }: ScannerProps) {
    const [schoolInfo, setSchoolInfo] = useState<SchoolInfo | null>(null);
    const [currentResult, setCurrentResult] = useState<EvaluationResult | null>(null);
    const [recentScans, setRecentScans] = useState<{ outbox: OutboxRecord; person?: PersonRecord }[]>([]);
    const [isOnline, setIsOnline] = useState(navigator.onLine);
    const [pendingCount, setPendingCount] = useState(0);
    const [isPairingOpen, setIsPairingOpen] = useState(false);
    const [isSyncing, setIsSyncing] = useState(false);
    const [manualCardInput, setManualCardInput] = useState('');
    const [scanMode, setScanMode] = useState<'auto' | 'entry' | 'exit'>('auto');

    // Operator PIN, Lock & Manual Modals
    const [isLocked, setIsLocked] = useState(false);
    const [isPinModalOpen, setIsPinModalOpen] = useState(false);
    const [isLookupModalOpen, setIsLookupModalOpen] = useState(false);
    const [isCountersModalOpen, setIsCountersModalOpen] = useState(false);
    const [isRegisterModalOpen, setIsRegisterModalOpen] = useState(false);
    const [registerRawUid, setRegisterRawUid] = useState<string | null>(null);
    const [pendingManualPerson, setPendingManualPerson] = useState<PersonRecord | null>(null);

    const lockTimerRef = useRef<NodeJS.Timeout | null>(null);

    // Inactivity lock handler (default: 5 minutes)
    const resetInactivityTimer = useCallback(async () => {
        if (lockTimerRef.current) {
            clearTimeout(lockTimerRef.current);
        }

        const pin = await getMeta<string>('operator_pin');
        if (pin) {
            lockTimerRef.current = setTimeout(() => {
                setIsLocked(true);
            }, 5 * 60 * 1000); // 5 minutes
        }
    }, []);

    // Load initial device metadata and recent outbox list
    const reloadState = useCallback(async () => {
        const token = await getMeta<string>('device_token');
        if (!token) {
            setIsPairingOpen(true);
        }

        const info = await getMeta<SchoolInfo>('school_info');
        if (info) {
            setSchoolInfo(info);
        }

        const pending = await db.outbox.where('sync_status').equals('pending').count();
        setPendingCount(pending);

        const outboxList = await db.outbox.orderBy('id').reverse().limit(10).toArray();
        const itemsWithPerson = await Promise.all(
            outboxList.map(async (outbox) => {
                if (outbox.person_id) {
                    const person = await db.persons.get(outbox.person_id);
                    return { outbox, person };
                }
                const identifier = await db.identifiers.where('credential_hash').equals(outbox.credential_hash).first();
                const person = identifier ? await db.persons.get(identifier.person_id) : undefined;
                return { outbox, person };
            })
        );
        setRecentScans(itemsWithPerson);
    }, []);

    // Perform scan evaluation
    const handleScan = useCallback(
        async (rawUid: string) => {
            if (!rawUid.trim() || isLocked) return;

            resetInactivityTimer();

            const pepper = (await getMeta<string>('rfid_pepper')) || 'schoolabsen-default-rfid-pepper';
            const hash = await computeClientHmac(rawUid, pepper);

            const result = await evaluateScan(hash, rawUid, scanMode);
            setCurrentResult(result);

            await reloadState();

            // Background trigger sync
            if (navigator.onLine) {
                syncService.flushOutbox().then(() => reloadState()).catch(() => {});
            }
        },
        [reloadState, scanMode, isLocked, resetInactivityTimer]
    );

    // Attach RFID Wedge Scanner listener
    useRfidWedgeScanner({
        onScan: handleScan,
    });

    // Lifecycle: auto sync, storage persistence request, online listener
    useEffect(() => {
        reloadState();
        requestPersistentStorageInfo();
        syncService.startAutoSync();
        resetInactivityTimer();

        const handleOnline = () => {
            setIsOnline(true);
            syncService.flushOutbox().then(() => reloadState()).catch(() => {});
        };

        const handleOffline = () => {
            setIsOnline(false);
        };

        const handleActivity = () => {
            if (!isLocked) {
                resetInactivityTimer();
            }
        };

        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);
        window.addEventListener('touchstart', handleActivity);
        window.addEventListener('keydown', handleActivity);
        window.addEventListener('mousemove', handleActivity);

        return () => {
            syncService.stopAutoSync();
            if (lockTimerRef.current) clearTimeout(lockTimerRef.current);
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('touchstart', handleActivity);
            window.removeEventListener('keydown', handleActivity);
            window.removeEventListener('mousemove', handleActivity);
        };
    }, [reloadState, resetInactivityTimer, isLocked]);

    const handleManualSync = async () => {
        setIsSyncing(true);
        try {
            await syncService.syncAll();
            await reloadState();
        } finally {
            setIsSyncing(false);
        }
    };

    const handleManualSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (manualCardInput.trim()) {
            handleScan(manualCardInput.trim());
            setManualCardInput('');
        }
    };

    // Operator chooses a person from manual lookup
    const handleSelectManualPerson = async (person: PersonRecord) => {
        setIsLookupModalOpen(false);
        const pin = await getMeta<string>('operator_pin');

        if (pin) {
            setPendingManualPerson(person);
            setIsPinModalOpen(true);
        } else {
            // No PIN configured yet, execute immediately
            await executeManualMark(person);
        }
    };

    // Execute the manual mark after PIN verification
    const executeManualMark = async (person: PersonRecord) => {
        const result = await evaluateManualMark(person, scanMode);
        setCurrentResult(result);
        setPendingManualPerson(null);
        await reloadState();

        if (navigator.onLine) {
            syncService.flushOutbox().then(() => reloadState()).catch(() => {});
        }
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans select-none">
            {/* Top Kiosk Status Bar */}
            <StatusBar
                schoolName={schoolInfo?.name ?? appName}
                isOnline={isOnline}
                pendingCount={pendingCount}
                onManualSync={handleManualSync}
                onOpenPairing={() => setIsPairingOpen(true)}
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
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <span>Cari Siswa Manual</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setIsCountersModalOpen(true)}
                            className="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Rekap Per Kelas</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => {
                                setRegisterRawUid(null);
                                setIsRegisterModalOpen(true);
                            }}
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
                            className="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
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
                    <ResultCard
                        result={currentResult}
                        onRegisterCard={(rawUid) => {
                            setRegisterRawUid(rawUid ?? null);
                            setIsRegisterModalOpen(true);
                        }}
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
                    <RecentScans items={recentScans} />
                </div>
            </main>

            {/* Pairing Modal */}
            <PairingModal
                isOpen={isPairingOpen}
                onClose={() => setIsPairingOpen(false)}
                onPaired={reloadState}
            />

            {/* Manual Lookup Modal (P2-SCN-02) */}
            <ManualLookupModal
                isOpen={isLookupModalOpen}
                onClose={() => setIsLookupModalOpen(false)}
                onSelectPerson={handleSelectManualPerson}
            />

            {/* Class Counters Modal (P2-SCN-04) */}
            <ClassCountersModal
                isOpen={isCountersModalOpen}
                onClose={() => setIsCountersModalOpen(false)}
            />

            {/* Action PIN Verification Modal */}
            <OperatorPinModal
                isOpen={isPinModalOpen}
                onClose={() => {
                    setIsPinModalOpen(false);
                    setPendingManualPerson(null);
                }}
                onSuccess={() => {
                    setIsPinModalOpen(false);
                    if (pendingManualPerson) {
                        executeManualMark(pendingManualPerson);
                    }
                }}
            />

            {/* Registration Modal (F4-11 / CRD-21, 22) */}
            <RegistrationModal
                isOpen={isRegisterModalOpen}
                initialRawUid={registerRawUid}
                onClose={() => {
                    setIsRegisterModalOpen(false);
                    setRegisterRawUid(null);
                }}
                onSuccess={reloadState}
            />

            {/* Kiosk Fullscreen Lock Screen (P2-SCN-01) */}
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
