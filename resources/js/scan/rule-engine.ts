import { db, getMeta } from './db';
import { sound } from './audio';
import type {
    EvaluationResult,
    PersonRecord,
    ScheduleRecord,
    SchoolInfo,
    CalendarRecord,
} from './types';

/**
 * Format date to YYYY-MM-DD
 */
export function getLocalIsoDate(date: Date = new Date()): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

/**
 * Format time to HH:mm:ss
 */
export function getLocalTimeString(date: Date = new Date()): string {
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const seconds = String(date.getSeconds()).padStart(2, '0');
    return `${hours}:${minutes}:${seconds}`;
}

/**
 * Get ISO day of week (1 = Monday, 7 = Sunday)
 */
export function getIsoDayOfWeek(date: Date = new Date()): number {
    const day = date.getDay();
    return day === 0 ? 7 : day;
}

/**
 * Evaluate attendance scan locally in pure client-side TypeScript.
 */
export async function evaluateScan(
    credentialHash: string,
    rawUid?: string,
    scanMode: 'auto' | 'entry' | 'exit' = 'auto'
): Promise<EvaluationResult> {
    const now = new Date();
    const dateStr = getLocalIsoDate(now);
    const timeStr = getLocalTimeString(now);
    const dayOfWeek = getIsoDayOfWeek(now);
    const isoTimestamp = now.toISOString();

    const eventUuid = crypto.randomUUID();

    // 1. Lookup identifier
    const identifier = await db.identifiers.where('credential_hash').equals(credentialHash).first();

    if (!identifier) {
        sound.playError();

        // Queue unknown card event as unassigned capture for server processing (CRD-22 / F2-21)
        await db.outbox.add({
            event_uuid: eventUuid,
            device_timestamp: isoTimestamp,
            credential_hash: credentialHash,
            identifier_raw: rawUid ?? null,
            scan_mode: scanMode,
            sync_status: 'pending',
            retry_count: 0,
            created_at: isoTimestamp,
        });

        const isOnline = typeof navigator !== 'undefined' ? navigator.onLine : true;

        return {
            status: 'unknown_identifier',
            raw_uid: rawUid,
            credential_hash: credentialHash,
            message: isOnline
                ? 'Kartu Belum Terdaftar'
                : 'Kartu belum terdaftar (disimpan offline). Pendaftaran kartu baru memerlukan koneksi internet.',
            hint: 'Gunakan tombol Pencarian Manual untuk presensi tanpa kartu.',
            timestamp: timeStr,
        };
    }

    // Check status if card is suspended or blocked (CRD-20, CRD-23 / F2-20)
    if (identifier.status === 'suspended') {
        sound.playError();
        return {
            status: 'card_suspended',
            message: 'Kartu Ditangguhkan (Hilang/Tertinggal)',
            hint: 'Silakan gunakan tombol Pencarian Manual operator untuk mencatat kehadiran.',
            timestamp: timeStr,
        };
    }

    if (identifier.status === 'blocked') {
        sound.playError();
        return {
            status: 'card_blocked',
            message: 'Kartu Diblokir Permanen',
            hint: 'Kartu dilaporkan hilang atau dicuri. Hubungi staf tata usaha untuk penggantian.',
            timestamp: timeStr,
        };
    }

    if (identifier.status && identifier.status !== 'active') {
        sound.playError();
        return {
            status: 'unknown_identifier',
            message: 'Kartu Tidak Aktif',
            hint: 'Silakan hubungi staf tata usaha.',
            timestamp: timeStr,
        };
    }

    // 2. Lookup person
    const person = await db.persons.get(identifier.person_id);

    if (!person) {
        sound.playError();
        return {
            status: 'unknown_identifier',
            message: 'Data Siswa / Pegawai Tidak Ditemukan',
            hint: 'Silakan gunakan tombol Pencarian Manual operator.',
            timestamp: timeStr,
        };
    }

    // 3. Debounce check
    const schoolInfo = await getMeta<SchoolInfo>('school_info');
    const debounceMinutes = schoolInfo?.settings?.debounce_minutes ?? 5;
    const attendanceToday = await db.attendance_today.get(person.id);

    if (attendanceToday?.last_scanned_at) {
        const lastScanTime = new Date(attendanceToday.last_scanned_at).getTime();
        const diffMs = now.getTime() - lastScanTime;
        const diffMinutes = diffMs / (1000 * 60);

        if (diffMinutes < debounceMinutes) {
            sound.playDuplicate();
            return {
                status: 'duplicate_ignored',
                message: `Tap Terlalu Cepat (Tunggu ${Math.ceil(debounceMinutes - diffMinutes)} menit)`,
                person,
                timestamp: timeStr,
            };
        }
    }

    // 4. Calendar holiday check
    const calendar = await db.calendar.where('date').equals(dateStr).first();
    if (calendar && !calendar.is_school_day) {
        sound.playDuplicate();
        return {
            status: 'holiday_ignored',
            message: `Hari Libur (${calendar.description ?? 'Libur Sekolah'})`,
            person,
            timestamp: timeStr,
        };
    }

    // 5. Schedule resolution
    let schedule: ScheduleRecord | undefined;

    if (person.class_group_id) {
        schedule = await db.schedules
            .where('class_group_id')
            .equals(person.class_group_id)
            .and((s) => s.day_of_week === dayOfWeek)
            .first();
    }

    if (!schedule) {
        schedule = await db.schedules
            .where('day_of_week')
            .equals(dayOfWeek)
            .first();
    }

    const checkinCutoff = schedule?.checkin_cutoff ?? schoolInfo?.settings?.checkin_cutoff ?? '07:00:00';
    const checkinEnd = schedule?.checkin_end ?? '11:00:00';
    const graceMinutes = schoolInfo?.settings?.late_grace_period_minutes ?? 0;

    // 6. Classification: In vs Out
    let resultStatus: 'present' | 'late' | 'checkout' = 'present';
    let attendanceType: 'in' | 'out' = 'in';
    let lateMinutes = 0;
    let message = 'Presensi Masuk Berhasil';

    const isExitExplicit = scanMode === 'exit';
    const isEntryExplicit = scanMode === 'entry';
    const hasAlreadyCheckedIn = Boolean(attendanceToday?.in_time);

    if (isExitExplicit || (hasAlreadyCheckedIn && timeStr > checkinEnd && !isEntryExplicit)) {
        // Check-Out
        attendanceType = 'out';
        resultStatus = 'checkout';
        message = 'Presensi Pulang Berhasil';
        sound.playCheckout();

        await db.attendance_today.put({
            person_id: person.id,
            in_time: attendanceToday?.in_time ?? null,
            out_time: timeStr,
            status: attendanceToday?.status ?? 'present',
            late_minutes: attendanceToday?.late_minutes ?? 0,
            last_scanned_at: isoTimestamp,
        });
    } else {
        // Check-In
        attendanceType = 'in';

        // Check if late
        if (timeStr > checkinCutoff) {
            const [cutoffH, cutoffM, cutoffS = 0] = checkinCutoff.split(':').map(Number);
            const cutoffDate = new Date(now);
            cutoffDate.setHours(cutoffH, cutoffM, cutoffS, 0);

            const lateDiffMs = now.getTime() - cutoffDate.getTime();
            const totalLateMinutes = Math.max(0, Math.floor(lateDiffMs / 60000));

            if (totalLateMinutes > graceMinutes) {
                lateMinutes = totalLateMinutes;
                resultStatus = 'late';
                message = `Presensi Masuk Terlambat (${lateMinutes} m)`;
                sound.playLate();
            } else {
                resultStatus = 'present';
                sound.playSuccess();
            }
        } else {
            resultStatus = 'present';
            sound.playSuccess();
        }

        await db.attendance_today.put({
            person_id: person.id,
            in_time: timeStr,
            out_time: attendanceToday?.out_time ?? null,
            status: resultStatus,
            late_minutes: lateMinutes,
            last_scanned_at: isoTimestamp,
        });
    }

    // 7. Write to offline outbox
    await db.outbox.add({
        event_uuid: eventUuid,
        device_timestamp: isoTimestamp,
        credential_hash: credentialHash,
        identifier_raw: rawUid ?? null,
        scan_mode: scanMode,
        sync_status: 'pending',
        retry_count: 0,
        created_at: isoTimestamp,
    });

    return {
        status: resultStatus,
        message,
        person,
        attendance_type: attendanceType,
        late_minutes: lateMinutes,
        timestamp: timeStr,
    };
}

/**
 * Evaluate and record a manual attendance mark by an operator (P2-SCN-03).
 */
export async function evaluateManualMark(
    person: PersonRecord,
    scanMode: 'auto' | 'entry' | 'exit' = 'entry',
    operatorNotes?: string
): Promise<EvaluationResult> {
    const now = new Date();
    const timeStr = getLocalTimeString(now);
    const dayOfWeek = getIsoDayOfWeek(now);
    const isoTimestamp = now.toISOString();
    const eventUuid = crypto.randomUUID();

    const schoolInfo = await getMeta<SchoolInfo>('school_info');
    const graceMinutes = schoolInfo?.late_grace_period_minutes ?? 0;

    // Resolve schedule
    const schedule =
        (await db.schedules
            .where('day_of_week')
            .equals(dayOfWeek)
            .filter((s) => s.class_group_id === person.class_group_id)
            .first()) ||
        (await db.schedules
            .where('day_of_week')
            .equals(dayOfWeek)
            .filter((s) => s.class_group_id === null && s.grade_id === null)
            .first());

    const attendanceToday = await db.attendance_today.get(person.id);

    let attendanceType: 'in' | 'out' = scanMode === 'exit' ? 'out' : 'in';
    if (scanMode === 'auto') {
        attendanceType = attendanceToday?.in_time ? 'out' : 'in';
    }

    let resultStatus: 'present' | 'late' | 'checkout' = 'present';
    let message = 'Presensi Masuk Tercatat (Manual)';
    let lateMinutes = 0;

    if (attendanceType === 'out') {
        resultStatus = 'checkout';
        message = 'Presensi Pulang Tercatat (Manual)';
        sound.playSuccess();

        await db.attendance_today.put({
            person_id: person.id,
            in_time: attendanceToday?.in_time ?? null,
            out_time: timeStr,
            status: attendanceToday?.status ?? 'present',
            late_minutes: attendanceToday?.late_minutes ?? 0,
            last_scanned_at: isoTimestamp,
        });
    } else {
        if (schedule?.checkin_cutoff && timeStr > schedule.checkin_cutoff) {
            const [cutoffH, cutoffM, cutoffS = 0] = schedule.checkin_cutoff.split(':').map(Number);
            const cutoffDate = new Date(now);
            cutoffDate.setHours(cutoffH, cutoffM, cutoffS, 0);

            const lateDiffMs = now.getTime() - cutoffDate.getTime();
            const totalLateMinutes = Math.max(0, Math.floor(lateDiffMs / 60000));

            if (totalLateMinutes > graceMinutes) {
                lateMinutes = totalLateMinutes;
                resultStatus = 'late';
                message = `Presensi Masuk Terlambat Manual (${lateMinutes} m)`;
                sound.playLate();
            } else {
                resultStatus = 'present';
                sound.playSuccess();
            }
        } else {
            resultStatus = 'present';
            sound.playSuccess();
        }

        await db.attendance_today.put({
            person_id: person.id,
            in_time: timeStr,
            out_time: attendanceToday?.out_time ?? null,
            status: resultStatus,
            late_minutes: lateMinutes,
            last_scanned_at: isoTimestamp,
        });
    }

    // Write to offline outbox with is_manual flag
    await db.outbox.add({
        event_uuid: eventUuid,
        device_timestamp: isoTimestamp,
        credential_hash: `MANUAL_PERSON_${person.id}`,
        identifier_raw: 'MANUAL_BY_OPERATOR',
        scan_mode: scanMode,
        is_manual: true,
        person_id: person.id,
        operator_notes: operatorNotes ?? 'Tandai manual oleh operator',
        sync_status: 'pending',
        retry_count: 0,
        created_at: isoTimestamp,
    });

    return {
        status: resultStatus,
        message,
        person,
        attendance_type: attendanceType,
        late_minutes: lateMinutes,
        timestamp: timeStr,
    };
}
