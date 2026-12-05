import { useState, useEffect, useCallback, useRef } from 'react';
import { db, getMeta, setMeta, requestPersistentStorageInfo } from './db';
import { computeClientHmac } from './crypto';
import { evaluateScan, evaluateManualMark, commitEarlyCheckout } from './rule-engine';
import { syncService } from './sync-service';
import { useRfidWedgeScanner } from './scanner-hook';
import { getScanContent, normalizeScanLocale, type ScanLocale } from './scan-content';
import type { EvaluationResult, OutboxRecord, PendingCheckoutData, PersonRecord, SchoolInfo } from './types';

export interface ScannerTerminalState {
    locale: ScanLocale;
    switchLocale: (next: ScanLocale) => Promise<void>;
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
    isEarlyModalOpen: boolean;
    earlyPerson: PersonRecord | null;
    earlyMinutes: number;
    earlyCheckoutStart: string | null;
    setIsEarlyModalOpen: (open: boolean) => void;
    submitEarlyReason: (reason: string, customNotes?: string) => Promise<void>;
    cancelEarlyCheckout: () => void;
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

export function useScannerTerminal(
    appName: string = 'SchoolAbsen Scanner',
    initialTimezone?: string,
    initialLocale?: string
): ScannerTerminalState {
    const [locale, setLocale] = useState<ScanLocale>(() => {
        if (initialLocale === 'en' || initialLocale === 'id') {
            return initialLocale;
        }
        try {
            const saved = typeof localStorage !== 'undefined' ? localStorage.getItem('scanner_locale') : null;
            return normalizeScanLocale(saved);
        } catch {
            return 'id';
        }
    });

    const switchLocale = useCallback(async (next: ScanLocale) => {
        setLocale(next);
        try {
            if (typeof localStorage !== 'undefined') {
                localStorage.setItem('scanner_locale', next);
            }
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (navigator.onLine) {
                await fetch('/locale', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                    },
                    body: JSON.stringify({ locale: next }),
                });
            }
        } catch {
            // Keep UI responsive offline even if server session sync fails
        }
    }, []);

    const [schoolInfo, setSchoolInfo] = useState<SchoolInfo | null>(() => {
        if (initialTimezone) {
            return {
                id: 0,
                name: appName,
                code: '',
                timezone: initialTimezone,
                locale: normalizeScanLocale(initialLocale),
                rfid_pepper: '',
                settings: {},
            };
        }
        return null;
    });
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

    // Early Departure Modal (Mandatory reason before committing checkout)
    const [isEarlyModalOpen, setIsEarlyModalOpen] = useState(false);
    const [earlyPerson, setEarlyPerson] = useState<PersonRecord | null>(null);
    const [earlyMinutes, setEarlyMinutes] = useState(0);
    const [earlyCheckoutStart, setEarlyCheckoutStart] = useState<string | null>(null);
    const [pendingEarlyCheckout, setPendingEarlyCheckout] = useState<PendingCheckoutData | null>(null);

    const lockTimerRef = useRef<NodeJS.Timeout | null>(null);
    const lastActivityRef = useRef<number>(0);
    const isProcessingScanRef = useRef<boolean>(false);
    const recentUidTimestampsRef = useRef<Map<string, number>>(new Map());
    const isModalActiveRef = useRef<boolean>(false);
    isModalActiveRef.current =
        isLocked || isPinModalOpen || isEarlyModalOpen || isLookupModalOpen || isRegisterModalOpen || isPairingOpen;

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
            if (initialTimezone && info.timezone !== initialTimezone) {
                info.timezone = initialTimezone;
                await setMeta('school_info', info);
            }
            setSchoolInfo(info);
        } else if (initialTimezone) {
            setSchoolInfo({
                id: 0,
                name: appName,
                code: '',
                timezone: initialTimezone,
                locale: normalizeScanLocale(initialLocale),
                rfid_pepper: '',
                settings: {},
            });
        }

        const pending = await db.outbox.where('sync_status').equals('pending').count();
        setPendingCount(pending);

        const rawOutboxList = await db.outbox.orderBy('id').reverse().limit(20).toArray();
        const seenUuids = new Set<string>();
        const outboxList: OutboxRecord[] = [];
        for (const item of rawOutboxList) {
            if (!seenUuids.has(item.event_uuid)) {
                seenUuids.add(item.event_uuid);
                outboxList.push(item);
                if (outboxList.length >= 10) break;
            }
        }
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
    }, [initialTimezone, appName]);

    // Perform scan evaluation
    const handleScan = useCallback(
        async (rawUid: string) => {
            const trimmedUid = rawUid.trim();
            if (!trimmedUid || isLocked || isModalActiveRef.current || isProcessingScanRef.current) return;

            // Guard against rapid physical double-taps (within 2000ms) causing duplicate cards
            const nowMs = Date.now();
            for (const [k, ts] of recentUidTimestampsRef.current.entries()) {
                if (nowMs - ts > 10000) {
                    recentUidTimestampsRef.current.delete(k);
                }
            }
            const cleanedKey = trimmedUid.toUpperCase().replace(/[^A-Z0-9]/g, '');
            const normalizedKey = cleanedKey.length > 0 ? cleanedKey : trimmedUid.toUpperCase();
            const lastTapMs = recentUidTimestampsRef.current.get(normalizedKey);
            if (lastTapMs && nowMs - lastTapMs < 2000) {
                return;
            }
            recentUidTimestampsRef.current.set(normalizedKey, nowMs);

            isProcessingScanRef.current = true;

            try {
                resetInactivityTimer();

                const pepper = (await getMeta<string>('rfid_pepper')) || 'schoolabsen-default-rfid-pepper';
                const hash = await computeClientHmac(trimmedUid, pepper);

                const result = await evaluateScan(hash, trimmedUid, scanMode, locale);

                if (result.requires_early_reason && result.pending_checkout && result.person) {
                    setCurrentResult(null);
                    setEarlyPerson(result.person);
                    setEarlyMinutes(result.early_minutes ?? 0);
                    setEarlyCheckoutStart(result.checkout_start ?? '14:00:00');
                    setPendingEarlyCheckout(result.pending_checkout);
                    setIsEarlyModalOpen(true);
                    return;
                }

                setCurrentResult(result);

                await reloadState();

                // Background trigger sync
                if (navigator.onLine) {
                    syncService.flushOutbox().then(() => reloadState()).catch(() => {});
                }
            } finally {
                isProcessingScanRef.current = false;
            }
        },
        [reloadState, scanMode, isLocked, resetInactivityTimer, locale]
    );

    // Attach RFID Wedge Scanner listener (disabled when locked or modal active so keyboard input isn't swallowed)
    useRfidWedgeScanner({
        onScan: handleScan,
        disabled:
            isLocked ||
            isPinModalOpen ||
            isEarlyModalOpen ||
            isLookupModalOpen ||
            isRegisterModalOpen ||
            isPairingOpen,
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
            await syncService.flushOutbox();
            await syncService.syncDeltas();
            await reloadState();
        } finally {
            setIsSyncing(false);
        }
    };

    const handleManualSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        const val = manualCardInput.trim();
        if (!val || isProcessingScanRef.current) return;
        setManualCardInput('');
        await handleScan(val);
    };

    const executeManualMark = async (person: PersonRecord) => {
        if (isProcessingScanRef.current) return;
        isProcessingScanRef.current = true;
        try {
            const result = await evaluateManualMark(person, scanMode, undefined, locale);
            setPendingManualPerson(null);

            if (result.requires_early_reason && result.pending_checkout && result.person) {
                setCurrentResult(null);
                setEarlyPerson(result.person);
                setEarlyMinutes(result.early_minutes ?? 0);
                setEarlyCheckoutStart(result.checkout_start ?? '14:00:00');
                setPendingEarlyCheckout(result.pending_checkout);
                setIsEarlyModalOpen(true);
                return;
            }

            setCurrentResult(result);
            await reloadState();

            if (navigator.onLine) {
                syncService.flushOutbox().then(() => reloadState()).catch(() => {});
            }
        } finally {
            isProcessingScanRef.current = false;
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

    const submitEarlyReason = useCallback(
        async (reason: string, customNotes?: string) => {
            const cleanReason = reason.trim();
            if (!cleanReason || !pendingEarlyCheckout || !earlyPerson || isProcessingScanRef.current) {
                return;
            }

            isProcessingScanRef.current = true;
            try {
                const prefix = getScanContent(locale).ruleEngine.earlyNotePrefix;
                const notes = `${prefix}: ${cleanReason}${customNotes ? ' (' + customNotes + ')' : ''}`;
                const committedResult = await commitEarlyCheckout(
                    earlyPerson,
                    pendingEarlyCheckout,
                    earlyMinutes,
                    earlyCheckoutStart ?? '14:00:00',
                    notes,
                    locale
                );

                setCurrentResult(committedResult);
                setIsEarlyModalOpen(false);
                setPendingEarlyCheckout(null);
                setEarlyPerson(null);

                await reloadState();

                if (navigator.onLine) {
                    syncService.flushOutbox().then(() => reloadState()).catch(() => {});
                }
            } finally {
                isProcessingScanRef.current = false;
            }
        },
        [pendingEarlyCheckout, earlyPerson, earlyMinutes, earlyCheckoutStart, reloadState, locale]
    );

    const cancelEarlyCheckout = useCallback(() => {
        setIsEarlyModalOpen(false);
        setPendingEarlyCheckout(null);
        setEarlyPerson(null);
        setCurrentResult(null);
    }, []);

    return {
        locale,
        switchLocale,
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
    };
}
