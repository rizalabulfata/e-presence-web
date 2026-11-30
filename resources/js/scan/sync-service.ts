import { db, getMeta, setMeta } from './db';
import { getLocalIsoDate, getLocalTimeString } from './rule-engine';
import type { OutboxRecord, SchoolInfo } from './types';

export class ScannerSyncService {
    private isSyncing = false;
    private timer: any = null;

    /**
     * Start automatic sync interval loop.
     */
    public startAutoSync(intervalMs = 8000): void {
        if (this.timer) return;
        this.timer = setInterval(() => {
            if (navigator.onLine) {
                this.flushOutbox().catch(() => {});
                this.syncDeltas().catch(() => {});
            }
        }, intervalMs);
    }

    public stopAutoSync(): void {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    }

    /**
     * Pull card and person changes since client cursor and apply to local IndexedDB (CRD-24, F2-22).
     */
    public async syncDeltas(): Promise<{ changesCount: number }> {
        const token = await getMeta<string>('device_token');
        if (!token) return { changesCount: 0 };

        const cursor = (await getMeta<number>('sync_cursor')) ?? 0;

        try {
            const res = await fetch(`/api/v1/scanner/sync?cursor=${cursor}`, {
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/json',
                    'X-App-Version': '1.0.0',
                },
            });

            if (!res.ok) return { changesCount: 0 };

            const data = await res.json();
            const changes = data.changes || [];

            if (changes.length > 0) {
                await db.transaction('rw', [db.identifiers, db.persons, db.meta], async () => {
                    for (const change of changes) {
                        if (change.entity_type === 'identifier') {
                            const p = change.payload;
                            if (p) {
                                if (p.tombstone || p.status !== 'active' || change.operation === 'deleted') {
                                    // Remove or mark non-active in local identifiers store
                                    await db.identifiers.delete(p.id);
                                } else {
                                    await db.identifiers.put({
                                        id: p.id,
                                        person_id: p.person_id,
                                        type: p.type ?? 'rfid_card',
                                        credential_hash: p.credential_hash,
                                        status: p.status,
                                    });
                                }
                            }
                        } else if (change.entity_type === 'person') {
                            if (change.operation === 'deleted') {
                                await db.persons.delete(Number(change.entity_id));
                            } else if (change.payload) {
                                await db.persons.put(change.payload);
                            }
                        }
                    }

                    if (data.cursor !== undefined) {
                        await setMeta('sync_cursor', data.cursor);
                    }
                    await setMeta('last_card_update', new Date().toISOString());
                });
            }

            return { changesCount: changes.length };
        } catch {
            return { changesCount: 0 };
        }
    }

    /**
     * Download and atomically hydrate initial offline snapshot.
     */
    public async bootstrapRoster(): Promise<{ success: boolean; count: number; message?: string }> {
        const token = await getMeta<string>('device_token');
        if (!token) {
            return { success: false, count: 0, message: 'Perangkat belum dipasangkan (token tidak ditemukan).' };
        }

        try {
            const res = await fetch('/api/v1/scanner/bootstrap', {
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/json',
                    'X-App-Version': '1.0.0',
                },
            });

            if (!res.ok) {
                throw new Error(`Bootstrap failed with HTTP ${res.status}`);
            }

            const data = await res.json();

            await db.transaction('rw', [db.persons, db.identifiers, db.schedules, db.calendar, db.attendance_today, db.meta], async () => {
                // Clear existing snapshot tables (including attendance_today so stale previous-day records are purged)
                await db.persons.clear();
                await db.identifiers.clear();
                await db.schedules.clear();
                await db.calendar.clear();
                await db.attendance_today.clear();

                // Bulk insert downloaded records
                if (data.persons?.length) await db.persons.bulkPut(data.persons);
                if (data.identifiers?.length) await db.identifiers.bulkPut(data.identifiers);
                if (data.schedules?.length) await db.schedules.bulkPut(data.schedules);
                if (data.calendar?.length) await db.calendar.bulkPut(data.calendar);

                const schoolTz = data.school?.timezone || 'Asia/Jakarta';
                const todayDateStr = data.server_time
                    ? getLocalIsoDate(new Date(data.server_time), schoolTz)
                    : getLocalIsoDate(new Date(), schoolTz);

                const parseTimeToSchoolTz = (val?: string | null): string | null => {
                    if (!val) return null;
                    if (val.includes('T') || (val.includes('-') && val.includes(':'))) {
                        const d = new Date(val);
                        if (!isNaN(d.getTime())) {
                            return getLocalTimeString(d, schoolTz);
                        }
                    }
                    return val.substring(0, 8);
                };

                // Update today's attendance state
                if (data.attendance_today) {
                    for (const [personIdStr, row] of Object.entries(data.attendance_today)) {
                        const personId = Number(personIdStr);
                        const r = row as any;
                        await db.attendance_today.put({
                            person_id: personId,
                            date: todayDateStr,
                            in_time: parseTimeToSchoolTz(r.in_time),
                            out_time: parseTimeToSchoolTz(r.out_time),
                            status: r.status ?? 'present',
                            late_minutes: r.late_minutes ?? 0,
                            last_scanned_at: r.out_time ?? r.in_time ?? new Date().toISOString(),
                        });
                    }
                }

                // Store metadata
                await setMeta('school_info', data.school);
                await setMeta('rfid_pepper', data.school?.rfid_pepper);
                await setMeta('sync_cursor', data.cursor ?? 0);
                await setMeta('last_sync_at', new Date().toISOString());
            });

            return { success: true, count: data.persons?.length ?? 0 };
        } catch (e: any) {
            return { success: false, count: 0, message: e.message };
        }
    }

    /**
     * Flush local offline outbox records in batches to the backend.
     */
    public async flushOutbox(): Promise<{ flushedCount: number; remainingCount: number }> {
        if (this.isSyncing) {
            const pending = await db.outbox.where('sync_status').equals('pending').count();
            return { flushedCount: 0, remainingCount: pending };
        }

        const token = await getMeta<string>('device_token');
        if (!token) return { flushedCount: 0, remainingCount: 0 };

        const pendingEvents = await db.outbox
            .where('sync_status')
            .equals('pending')
            .limit(50)
            .toArray();

        if (pendingEvents.length === 0) {
            return { flushedCount: 0, remainingCount: 0 };
        }

        this.isSyncing = true;

        try {
            // Mark items as syncing
            const eventIds = pendingEvents.map((e) => e.id!).filter(Boolean);
            await db.outbox.where('id').anyOf(eventIds).modify({ sync_status: 'syncing' });

            const payload = {
                events: pendingEvents.map((e) => ({
                    event_uuid: e.event_uuid,
                    device_timestamp: e.device_timestamp,
                    credential_hash: e.credential_hash,
                    identifier_raw: e.identifier_raw,
                    scan_mode: e.scan_mode,
                    is_manual: e.is_manual ?? false,
                    person_id: e.person_id ?? null,
                    operator_notes: e.operator_notes ?? null,
                })),
            };

            const res = await fetch('/api/v1/scanner/events/batch', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/json',
                    'X-App-Version': '1.0.0',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                throw new Error(`Batch upload returned status ${res.status}`);
            }

            const data = await res.json();
            const results = data.results || [];

            // Update outbox items based on results
            for (const r of results) {
                const outboxRecord = pendingEvents.find((e) => e.event_uuid === r.event_uuid);
                if (outboxRecord?.id) {
                    if (r.status === 'accepted' || r.is_idempotent_replay) {
                        await db.outbox.update(outboxRecord.id, {
                            sync_status: 'synced',
                            error_message: null,
                        });
                    } else if (r.status === 'rejected') {
                        await db.outbox.update(outboxRecord.id, {
                            sync_status: 'failed',
                            error_message: r.reject_reason ?? 'Ditolak server',
                        });
                    } else {
                        await db.outbox.update(outboxRecord.id, {
                            sync_status: 'pending',
                            retry_count: outboxRecord.retry_count + 1,
                            error_message: r.message ?? 'Gagal upload',
                        });
                    }
                }
            }

            await setMeta('last_sync_at', new Date().toISOString());

            const remaining = await db.outbox.where('sync_status').equals('pending').count();
            return { flushedCount: pendingEvents.length, remainingCount: remaining };
        } catch (err: any) {
            // Revert syncing items back to pending
            const eventIds = pendingEvents.map((e) => e.id!).filter(Boolean);
            await db.outbox.where('id').anyOf(eventIds).modify((e) => {
                e.sync_status = 'pending';
                e.retry_count += 1;
                e.error_message = err.message;
            });

            const remaining = await db.outbox.where('sync_status').equals('pending').count();
            return { flushedCount: 0, remainingCount: remaining };
        } finally {
            this.isSyncing = false;
        }
    }
}

export const syncService = new ScannerSyncService();
