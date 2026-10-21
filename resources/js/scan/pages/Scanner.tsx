import React, { useEffect, useState, useCallback } from 'react';
import { db, getMeta, requestPersistentStorageInfo } from '../db';
import { computeClientHmac } from '../crypto';
import { evaluateScan } from '../rule-engine';
import { syncService } from '../sync-service';
import { useRfidWedgeScanner } from '../scanner-hook';
import { StatusBar } from '../components/StatusBar';
import { ResultCard } from '../components/ResultCard';
import { RecentScans } from '../components/RecentScans';
import { PairingModal } from '../components/PairingModal';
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
            if (!rawUid.trim()) return;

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
        [reloadState, scanMode]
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

        const handleOnline = () => {
            setIsOnline(true);
            syncService.flushOutbox().then(() => reloadState()).catch(() => {});
        };

        const handleOffline = () => {
            setIsOnline(false);
        };

        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);

        return () => {
            syncService.stopAutoSync();
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
        };
    }, [reloadState]);

    const handleManualSync = async () => {
        setIsSyncing(true);
        try {
            await syncService.flushOutbox();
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
                    <ResultCard result={currentResult} />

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
        </div>
    );
}
