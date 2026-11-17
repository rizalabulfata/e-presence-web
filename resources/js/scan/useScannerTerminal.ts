import { useState, useEffect, useCallback, useRef } from 'react';
import { db, getMeta, requestPersistentStorageInfo } from './db';
import { computeClientHmac } from './crypto';
import { evaluateScan, evaluateManualMark } from './rule-engine';
import { syncService } from './sync-service';
import { useRfidWedgeScanner } from './scanner-hook';
import type { EvaluationResult, OutboxRecord, PersonRecord, SchoolInfo } from './types';

export interface ScannerTerminalState {
    schoolInfo: SchoolInfo | null;
    currentResult: EvaluationResult | null;
    recentScans: { outbox: OutboxRecord; person?: PersonRecord }[];
    isOnline: boolean;
    pendingCount: number;
    isPairingOpen: boolean;
    isSyncing: boolean;
    manualCardInput: string;
    scanMode: 'auto' | 'entry' | 'exit';
    isLocked: boolean;
    isPinModalOpen: boolean;
    isLookupModalOpen: boolean;
    isCountersModalOpen: boolean;
    isRegisterModalOpen: boolean;
    registerRawUid: string | null;
    pendingManualPerson: PersonRecord | null;
    setIsPairingOpen: (open: boolean) => void;
    setIsPinModalOpen: (open: boolean) => void;
    setIsLookupModalOpen: (open: boolean) => void;
    setIsCountersModalOpen: (open: boolean) => void;
    setIsRegisterModalOpen: (open: boolean) => void;
    setRegisterRawUid: (uid: string | null) => void;
    setIsLocked: (locked: boolean) => void;
    setManualCardInput: (val: string) => void;
    setScanMode: (mode: 'auto' | 'entry' | 'exit') => void;
    handleManualSubmit: (e: React.FormEvent) => Promise<void>;
    handleManualSync: () => Promise<void>;
    handleSelectManualPerson: (person: PersonRecord) => Promise<void>;
    executeManualMark: (person: PersonRecord) => Promise<void>;
    handleOpenPairing: () => void;
    handleRegisterCard: (rawUid?: string) => void;
    reloadState: () => Promise<void>;
    resetInactivityTimer: () => Promise<void>;
    setCurrentResult: React.Dispatch<React.SetStateAction<EvaluationResult | null>>;
}

const ACTIVITY_THROTTLE_MS = 2500;

export function useScannerTerminal(appName: string = 'SchoolAbsen Scanner'): ScannerTerminalState {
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
    const lastActivityRef = useRef<number>(0);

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
            if (isLocked) return;
            const now = Date.now();
            if (now - lastActivityRef.current < ACTIVITY_THROTTLE_MS) return;
            lastActivityRef.current = now;
            resetInactivityTimer();
        };

        const passive = { passive: true } as const;
        window.addEventListener('online', handleOnline);
        window.addEventListener('offline', handleOffline);
        window.addEventListener('touchstart', handleActivity, passive);
        window.addEventListener('keydown', handleActivity);
        window.addEventListener('mousemove', handleActivity, passive);

        return () => {
            syncService.stopAutoSync();
            if (lockTimerRef.current) clearTimeout(lockTimerRef.current);
            window.removeEventListener('online', handleOnline);
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('touchstart', handleActivity);
            window.removeEventListener('keydown', handleActivity);
            window.removeEventListener('mousemove', handleActivity);
        };
    }, [reloadState, isLocked, resetInactivityTimer]);

    const handleManualSync = async () => {
        setIsSyncing(true);
        try {
            await syncService.triggerFullSync();
            await reloadState();
        } finally {
            setIsSyncing(false);
        }
    };

    const handleManualSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (manualCardInput.trim()) {
            await handleScan(manualCardInput.trim());
            setManualCardInput('');
        }
    };

    const executeManualMark = async (person: PersonRecord) => {
        const result = await evaluateManualMark(person, scanMode);
        setCurrentResult(result);
        setPendingManualPerson(null);
        await reloadState();

        if (navigator.onLine) {
            syncService.flushOutbox().then(() => reloadState()).catch(() => {});
        }
    };

    const handleSelectManualPerson = async (person: PersonRecord) => {
        setIsLookupModalOpen(false);
        const pin = await getMeta<string>('operator_pin');

        if (pin) {
            setPendingManualPerson(person);
            setIsPinModalOpen(true);
        } else {
            await executeManualMark(person);
        }
    };

    const handleOpenPairing = () => {
        setIsPairingOpen(true);
    };

    const handleRegisterCard = (rawUid?: string) => {
        setRegisterRawUid(rawUid ?? null);
        setIsRegisterModalOpen(true);
    };

    return {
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
    };
}
