import Dexie, { type Table } from 'dexie';
import type {
    PersonRecord,
    IdentifierRecord,
    ScheduleRecord,
    CalendarRecord,
    AttendanceTodayRecord,
    OutboxRecord,
    MetaRecord,
} from './types';

export class ScannerDatabase extends Dexie {
    persons!: Table<PersonRecord, number>;
    identifiers!: Table<IdentifierRecord, number>;
    schedules!: Table<ScheduleRecord, number>;
    calendar!: Table<CalendarRecord, number>;
    attendance_today!: Table<AttendanceTodayRecord, number>;
    outbox!: Table<OutboxRecord, number>;
    meta!: Table<MetaRecord, string>;

    constructor() {
        super('SchoolAbsenScannerDB');

        this.version(1).stores({
            outbox: '++id, uuid, sync_status, scanned_at, identifier_hash',
            roster: '++id, person_id, identifier_hash, role',
        });

        // Version 2: Complete domain schema for offline kiosk operation
        this.version(2).stores({
            persons: 'id, identifier_number, class_group_id, type',
            identifiers: 'id, person_id, credential_hash',
            schedules: 'id, day_of_week, class_group_id, grade_id',
            calendar: 'id, date',
            attendance_today: 'person_id, status',
            outbox: '++id, event_uuid, sync_status, created_at, credential_hash',
            meta: 'key',
        });

        // Version 3: Biometric identifier indexing (P3-SCN-04)
        this.version(3).stores({
            identifiers: 'id, person_id, credential_hash, type',
        });
    }
}

export const db = new ScannerDatabase();

/**
 * Storage persistence request and quota monitoring helper.
 */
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
        const quotaBytes = estimate.quota;
        const usageBytes = estimate.usage;
        const percentUsed = quotaBytes && usageBytes ? (usageBytes / quotaBytes) * 100 : 0;

        return {
            isPersisted,
            quotaBytes,
            usageBytes,
            percentUsed: Math.round(percentUsed * 100) / 100,
        };
    }

    return { isPersisted };
}

/**
 * Helper to get metadata value by key.
 */
export async function getMeta<T = any>(key: string, defaultValue: T | null = null): Promise<T | null> {
    const item = await db.meta.get(key);
    return item ? item.value : defaultValue;
}

/**
 * Helper to set metadata key/value pair.
 */
export async function setMeta(key: string, value: any): Promise<void> {
    await db.meta.put({ key, value });
}
