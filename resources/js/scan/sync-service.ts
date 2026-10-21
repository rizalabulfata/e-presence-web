import { db, getMeta, setMeta } from './db';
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
                // Clear existing snapshot tables
                await db.persons.clear();
                await db.identifiers.clear();
                await db.schedules.clear();
                await db.calendar.clear();

                // Bulk insert downloaded records
                if (data.persons?.length) await db.persons.bulkPut(data.persons);
                if (data.identifiers?.length) await db.identifiers.bulkPut(data.identifiers);
                if (data.schedules?.length) await db.schedules.bulkPut(data.schedules);
                if (data.calendar?.length) await db.calendar.bulkPut(data.calendar);

                // Update today's attendance state
                if (data.attendance_today) {
                    for (const [personIdStr, row] of Object.entries(data.attendance_today)) {
                        const personId = Number(personIdStr);
                        const r = row as any;
                        await db.attendance_today.put({
                            person_id: personId,
                            in_time: r.in_time ? r.in_time.split('T')[1]?.substring(0, 8) ?? r.in_time : null,
                            out_time: r.out_time ? r.out_time.split('T')[1]?.substring(0, 8) ?? r.out_time : null,
                            status: r.status ?? 'present',
                            late_minutes: r.late_minutes ?? 0,
                            last_scanned_at: r.in_time ?? new Date().toISOString(),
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
