import Dexie, { type Table } from 'dexie';

export interface OutboxEvent {
    id?: number;
    uuid: string;
    school_id: number;
    device_id: string;
    identifier_hash: string;
    scanned_at: string;
    sync_status: 'pending' | 'syncing' | 'synced' | 'failed';
    retry_count: number;
    error_message?: string;
}

export interface CachedPerson {
    id: number;
    school_id: number;
    person_id: string;
    full_name: string;
    role: 'student' | 'teacher' | 'staff';
    class_name?: string;
    identifier_hash: string;
    updated_at: string;
}

export class ScannerDatabase extends Dexie {
    outbox!: Table<OutboxEvent, number>;
    roster!: Table<CachedPerson, number>;

    constructor() {
        super('SchoolAbsenScannerDB');
        this.version(1).stores({
            outbox: '++id, uuid, sync_status, scanned_at, identifier_hash',
            roster: '++id, person_id, identifier_hash, role',
        });
    }
}

export const db = new ScannerDatabase();

// Ingest scan into local outbox
export async function queueScan(identifierHash: string, schoolId = 1, deviceId = 'Kiosk-01'): Promise<OutboxEvent> {
    const event: OutboxEvent = {
        uuid: crypto.randomUUID(),
        school_id: schoolId,
        device_id: deviceId,
        identifier_hash: identifierHash,
        scanned_at: new Date().toISOString(),
        sync_status: 'pending',
        retry_count: 0,
    };
    const id = await db.outbox.add(event);
    return { ...event, id };
}

// Find local person by identifier hash
export async function lookupPerson(identifierHash: string): Promise<CachedPerson | undefined> {
    return await db.roster.where('identifier_hash').equals(identifierHash).first();
}

// Benchmark local lookup with 3,000 cached records
export async function runLocalLookupBenchmark(count = 3000): Promise<{
    totalRecords: number;
    lookupIterations: number;
    p95Ms: number;
    averageMs: number;
    minMs: number;
    maxMs: number;
}> {
    const existingCount = await db.roster.count();
    if (existingCount < count) {
        const batch: CachedPerson[] = [];
        for (let i = 1; i <= count; i++) {
            batch.push({
                id: i,
                school_id: 1,
                person_id: `STD-${i.toString().padStart(5, '0')}`,
                full_name: `Student Sample ${i}`,
                role: 'student',
                class_name: `Class ${(i % 12) + 1}-A`,
                identifier_hash: `CARD_HASH_${i.toString(16).padStart(8, '0')}`,
                updated_at: new Date().toISOString(),
            });
        }
        await db.roster.bulkPut(batch);
    }

    // Run 100 random lookups and calculate percentiles
    const iterations = 100;
    const durations: number[] = [];

    for (let j = 0; j < iterations; j++) {
        const randomIndex = Math.floor(Math.random() * count) + 1;
        const targetHash = `CARD_HASH_${randomIndex.toString(16).padStart(8, '0')}`;

        const t0 = performance.now();
        await db.roster.where('identifier_hash').equals(targetHash).first();
        const t1 = performance.now();

        durations.push(t1 - t0);
    }

    durations.sort((a, b) => a - b);
    const p95Index = Math.floor(durations.length * 0.95);
    const p95Ms = Number(durations[p95Index].toFixed(2));
    const averageMs = Number((durations.reduce((a, b) => a + b, 0) / durations.length).toFixed(2));
    const minMs = Number(durations[0].toFixed(2));
    const maxMs = Number(durations[durations.length - 1].toFixed(2));

    return {
        totalRecords: count,
        lookupIterations: iterations,
        p95Ms,
        averageMs,
        minMs,
        maxMs,
    };
}

// Persistent Storage & Quota Estimation (P0-SPK-16)
export async function requestPersistentStorageInfo(): Promise<{
    isPersisted: boolean;
    quotaBytes?: number;
    usageBytes?: number;
    percentUsed?: number;
}> {
    let isPersisted = false;
    if (navigator.storage && navigator.storage.persist) {
        isPersisted = await navigator.storage.persist();
    }

    if (navigator.storage && navigator.storage.estimate) {
        const estimate = await navigator.storage.estimate();
        const quota = estimate.quota ?? 0;
        const usage = estimate.usage ?? 0;
        const percentUsed = quota > 0 ? Number(((usage / quota) * 100).toFixed(2)) : 0;

        return {
            isPersisted,
            quotaBytes: quota,
            usageBytes: usage,
            percentUsed,
        };
    }

    return { isPersisted };
}
