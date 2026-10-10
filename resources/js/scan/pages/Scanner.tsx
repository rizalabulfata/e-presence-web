import React, { useEffect, useState, useCallback } from 'react';
import {
    db,
    queueScan,
    lookupPerson,
    runLocalLookupBenchmark,
    requestPersistentStorageInfo,
    type OutboxEvent,
    type CachedPerson,
} from '../db';
import { useRfidWedgeScanner } from '../scanner-hook';

interface ScannerProps {
    appName?: string;
    mode?: string;
    deviceStatus?: string;
    reverb?: {
        key?: string;
        host?: string;
        port?: number;
        scheme?: string;
    };
}

export default function Scanner({ appName = 'SchoolAbsen Scanner' }: ScannerProps) {
    const [events, setEvents] = useState<OutboxEvent[]>([]);
    const [lastResolvedPerson, setLastResolvedPerson] = useState<CachedPerson | null>(null);
    const [isOnline, setIsOnline] = useState(navigator.onLine);
    const [isSwRegistered, setIsSwRegistered] = useState(false);
    const [storageInfo, setStorageInfo] = useState<{
        isPersisted: boolean;
        quotaBytes?: number;
        usageBytes?: number;
        percentUsed?: number;
    } | null>(null);
    const [benchmarkResult, setBenchmarkResult] = useState<{
        totalRecords: number;
        lookupIterations: number;
        p95Ms: number;
        averageMs: number;
        minMs: number;
        maxMs: number;
    } | null>(null);
    const [isBenchmarking, setIsBenchmarking] = useState(false);
    const [manualCardUid, setManualCardUid] = useState('');
    const [syncMessage, setSyncMessage] = useState<string>('');

    // Load recent outbox events
    const reloadEvents = useCallback(async () => {
        const list = await db.outbox.orderBy('id').reverse().limit(10).toArray();
        setEvents(list);
    }, []);

    // Handle scan event from wedge or manual trigger
    const handleScan = useCallback(async (uid: string) => {
        // Enqueue to local IndexedDB outbox
        const outboxEvent = await queueScan(uid);
        await reloadEvents();

        // Local lookup in IndexedDB
        const person = await lookupPerson(uid);
        if (person) {
            setLastResolvedPerson(person);
        } else {
            setLastResolvedPerson({
                id: 0,
                school_id: 1,
                person_id: 'UNKNOWN',
                full_name: `Unregistered Card (${uid})`,
                role: 'student',
                identifier_hash: uid,
                updated_at: new Date().toISOString(),
            });
        }
    }, [reloadEvents]);

    // Attach RFID Wedge Scanner listener
    useRfidWedgeScanner({
        onScan: handleScan,
    });

    // PWA Service Worker Registration & Online Status
    useEffect(() => {
        const handleOnline = () => setIsOnline(true);
        const handleOffline = () => setIsOnline(false);

        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker
                .register('/scan/sw.js', { scope: '/scan/' })
                .then(() => setIsSwRegistered(true))
                .catch((err) => console.error('SW registration error:', err));

            navigator.serviceWorker.addEventListener('message', (event) => {
                if (event.data?.type === 'BACKGROUND_SYNC_TRIGGER') {
                    setSyncMessage('Background sync event triggered by Service Worker');
                }
            });
        }

        void requestPersistentStorageInfo().then(setStorageInfo);
        void reloadEvents();

        return () => {
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
        };
    }, [reloadEvents]);

    const handleRunBenchmark = async () => {
        setIsBenchmarking(true);
        try {
            const result = await runLocalLookupBenchmark(3000);
            setBenchmarkResult(result);
        } finally {
            setIsBenchmarking(false);
        }
    };

    const handleManualScanSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (manualCardUid.trim()) {
            void handleScan(manualCardUid.trim().toUpperCase());
            setManualCardUid('');
        }
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col p-4 sm:p-6 font-sans">
            {/* Header */}
            <header className="flex flex-wrap items-center justify-between border-b border-slate-800 pb-4 mb-6 gap-4">
                <div>
                    <h1 className="text-xl sm:text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                        <span>📟</span> {appName}
                    </h1>
                    <p className="text-xs text-slate-400">Offline-First Attendance Scanner (Phase 0 Spike)</p>
                </div>
                <div className="flex items-center gap-2">
                    <span
                        className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium ${
                            isOnline
                                ? 'bg-emerald-950 text-emerald-400 border border-emerald-800'
                                : 'bg-amber-950 text-amber-400 border border-amber-800'
                        }`}
                    >
                        <span className={`w-2 h-2 rounded-full ${isOnline ? 'bg-emerald-400' : 'bg-amber-400'}`} />
                        {isOnline ? 'Online' : 'Offline'}
                    </span>
                    <span
                        className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium border ${
                            isSwRegistered
                                ? 'bg-sky-950 text-sky-400 border-sky-800'
                                : 'bg-slate-800 text-slate-400 border-slate-700'
                        }`}
                    >
                        PWA SW: {isSwRegistered ? 'Active (/scan/)' : 'Waiting'}
                    </span>
                </div>
            </header>

            {/* Main Interactive Grid */}
            <main className="grid grid-cols-1 lg:grid-cols-3 gap-6 flex-1">
                {/* Scanner Interface */}
                <section className="lg:col-span-2 space-y-6">
                    {/* Active Tap Panel */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg">
                        <div className="flex items-center justify-between mb-4">
                            <h2 className="text-lg font-semibold text-slate-100">Card Tap Sensor</h2>
                            <span className="text-xs text-emerald-400 font-mono bg-emerald-950/60 px-2 py-0.5 rounded border border-emerald-900">
                                Wedge Ready
                            </span>
                        </div>

                        {lastResolvedPerson ? (
                            <div className="p-4 rounded-lg bg-slate-800/80 border border-slate-700 flex items-center gap-4 animate-in fade-in">
                                <div className="w-14 h-14 rounded-full bg-emerald-900/60 border border-emerald-700 text-emerald-300 flex items-center justify-center text-2xl font-bold">
                                    ✓
                                </div>
                                <div className="flex-1">
                                    <div className="text-xs text-emerald-400 font-semibold uppercase tracking-wider">
                                        Card Recognized
                                    </div>
                                    <div className="text-lg font-bold text-white">{lastResolvedPerson.full_name}</div>
                                    <div className="text-xs text-slate-400">
                                        ID: {lastResolvedPerson.person_id} | Class: {lastResolvedPerson.class_name || 'N/A'}
                                    </div>
                                </div>
                            </div>
                        ) : (
                            <div className="p-8 rounded-lg border-2 border-dashed border-slate-800 text-center flex flex-col items-center justify-center">
                                <div className="text-4xl mb-2">💳</div>
                                <div className="text-sm font-medium text-slate-300">Tap RFID card or badge</div>
                                <p className="text-xs text-slate-500 mt-1 max-w-sm">
                                    Hardware USB wedge scanner listener is active. Keystrokes with bursts under 50ms are captured automatically.
                                </p>
                            </div>
                        )}

                        {/* Manual Card Simulation Input */}
                        <form onSubmit={handleManualScanSubmit} className="mt-4 flex gap-2">
                            <input
                                type="text"
                                value={manualCardUid}
                                onChange={(e) => setManualCardUid(e.target.value)}
                                placeholder="Simulate RFID Card UID (e.g. A1B2C3D4)"
                                className="flex-1 bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-emerald-500"
                            />
                            <button
                                type="submit"
                                className="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg text-sm font-semibold transition"
                            >
                                Tap Card
                            </button>
                        </form>
                    </div>

                    {/* Outbox Events Log (IndexedDB Dexie) */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-6">
                        <div className="flex items-center justify-between mb-3">
                            <h2 className="text-base font-semibold text-slate-100">IndexedDB Outbox Queue (Dexie)</h2>
                            <span className="text-xs text-slate-400">{events.length} recent events</span>
                        </div>
                        {events.length === 0 ? (
                            <div className="text-xs text-slate-500 py-4 text-center">Outbox is empty. Tap a card to record attendance.</div>
                        ) : (
                            <div className="space-y-2 max-h-56 overflow-y-auto">
                                {events.map((ev) => (
                                    <div
                                        key={ev.id || ev.uuid}
                                        className="flex items-center justify-between p-2.5 rounded bg-slate-950 border border-slate-800/80 text-xs font-mono"
                                    >
                                        <div className="truncate pr-2">
                                            <span className="text-slate-400">UID:</span> <span className="text-emerald-400 font-semibold">{ev.identifier_hash}</span>
                                            <span className="text-slate-600 mx-1.5">|</span>
                                            <span className="text-slate-500">{new Date(ev.scanned_at).toLocaleTimeString()}</span>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <span className="px-1.5 py-0.5 rounded text-[10px] bg-sky-950 text-sky-400 border border-sky-800">
                                                {ev.sync_status}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                        {syncMessage && (
                            <p className="mt-3 text-xs text-sky-400 bg-sky-950/40 p-2 rounded border border-sky-900/50">
                                {syncMessage}
                            </p>
                        )}
                    </div>
                </section>

                {/* Performance & Storage Spikes Sidebar */}
                <aside className="space-y-6">
                    {/* Spike 0.2: Local Lookup Benchmark (P0-SPK-15) */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5">
                        <h2 className="text-sm font-bold uppercase tracking-wider text-slate-300 mb-2">
                            P0-SPK-15: Local Lookup Benchmark
                        </h2>
                        <p className="text-xs text-slate-400 mb-4">
                            Tests IndexedDB index lookup time against 3,000 cached persons and calculates p95 resolution latency.
                        </p>
                        <button
                            type="button"
                            onClick={() => void handleRunBenchmark()}
                            disabled={isBenchmarking}
                            className="w-full bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-medium py-2 px-3 rounded-lg text-xs transition"
                        >
                            {isBenchmarking ? 'Benchmarking 3,000 Records...' : 'Run 3,000 Persons Benchmark'}
                        </button>

                        {benchmarkResult && (
                            <div className="mt-4 p-3 bg-slate-950 rounded-lg border border-indigo-900/40 text-xs space-y-1">
                                <div className="text-indigo-400 font-bold mb-1">Results (100 Iterations):</div>
                                <div className="flex justify-between">
                                    <span className="text-slate-400">Total Roster:</span>
                                    <span className="font-mono text-white">{benchmarkResult.totalRecords.toLocaleString()}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-400">p95 Latency:</span>
                                    <span className="font-mono text-emerald-400 font-bold">{benchmarkResult.p95Ms} ms</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-400">Average:</span>
                                    <span className="font-mono text-slate-200">{benchmarkResult.averageMs} ms</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-slate-400">Min / Max:</span>
                                    <span className="font-mono text-slate-400">{benchmarkResult.minMs} ms / {benchmarkResult.maxMs} ms</span>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Spike 0.2: Storage Quota & Persistence (P0-SPK-16) */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5">
                        <h2 className="text-sm font-bold uppercase tracking-wider text-slate-300 mb-2">
                            P0-SPK-16: Storage Quota
                        </h2>
                        {storageInfo ? (
                            <div className="space-y-2 text-xs">
                                <div className="flex justify-between">
                                    <span className="text-slate-400">Persistent Storage:</span>
                                    <span className={storageInfo.isPersisted ? 'text-emerald-400 font-medium' : 'text-amber-400'}>
                                        {storageInfo.isPersisted ? 'Granted' : 'Standard'}
                                    </span>
                                </div>
                                {storageInfo.quotaBytes !== undefined && (
                                    <>
                                        <div className="flex justify-between">
                                            <span className="text-slate-400">Quota:</span>
                                            <span className="font-mono text-slate-300">
                                                {(storageInfo.quotaBytes / (1024 * 1024)).toFixed(0)} MB
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-slate-400">Usage:</span>
                                            <span className="font-mono text-slate-300">
                                                {(storageInfo.usageBytes ? storageInfo.usageBytes / (1024 * 1024) : 0).toFixed(2)} MB ({storageInfo.percentUsed}%)
                                            </span>
                                        </div>
                                    </>
                                )}
                            </div>
                        ) : (
                            <p className="text-xs text-slate-500">Estimating quota...</p>
                        )}
                    </div>
                </aside>
            </main>
        </div>
    );
}
