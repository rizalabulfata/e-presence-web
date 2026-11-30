import { db, getMeta } from './db';
import { sound } from './audio';
import { formatIndonesianTime, getTimezoneLabel } from './scan-content';
import type {
    EvaluationResult,
    PendingCheckoutData,
    PersonRecord,
    ScheduleRecord,
    SchoolInfo,
    CalendarRecord,
} from './types';

/**
 * Format date to YYYY-MM-DD
 */
/**
 * Format date to YYYY-MM-DD in the school's configured timezone.
 */
export function getLocalIsoDate(date: Date = new Date(), timeZone: string = 'Asia/Jakarta'): string {
    const formatter = new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });
    return formatter.format(date);
}

/**
 * Format time to HH:mm:ss in the school's configured timezone.
 */
export function getLocalTimeString(date: Date = new Date(), timeZone: string = 'Asia/Jakarta'): string {
    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
    return formatter.format(date);
}

/**
 * Get ISO day of week (1 = Monday, 7 = Sunday) in the school's configured timezone.
 */
export function getIsoDayOfWeek(date: Date = new Date(), timeZone: string = 'Asia/Jakarta'): number {
    const formatter = new Intl.DateTimeFormat('en-US', {
        timeZone,
        weekday: 'short',
    });
    const dayStr = formatter.format(date);
    const dayMap: Record<string, number> = {
        Mon: 1,
        Tue: 2,
        Wed: 3,
        Thu: 4,
        Fri: 5,
        Sat: 6,
        Sun: 7,
    };
    return dayMap[dayStr] ?? 1;
}

/**
 * Convert time string HH:mm:ss to total seconds from start of day.
 */
export function timeStringToSeconds(t: string): number {
    const [h = 0, m = 0, s = 0] = t.split(':').map(Number);
    return h * 3600 + m * 60 + s;
}

/**
 * Evaluate attendance scan locally in pure client-side TypeScript.
 */
export async function evaluateScan(
    credentialHash: string,
    rawUid?: string,
    scanMode: 'auto' | 'entry' | 'exit' = 'auto'
): Promise<EvaluationResult> {
    const schoolInfo = await getMeta<SchoolInfo>('school_info');
    const schoolTz = schoolInfo?.timezone || 'Asia/Jakarta';
    const tzLabel = getTimezoneLabel(schoolTz);

    const now = new Date();
    const dateStr = getLocalIsoDate(now, schoolTz);
    const timeStr = getLocalTimeString(now, schoolTz);
    const dayOfWeek = getIsoDayOfWeek(now, schoolTz);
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

    // 3. Debounce & same-day check (ignore stale attendance_today from previous days!)
    const debounceMinutes = schoolInfo?.settings?.debounce_minutes ?? 5;
    const rawToday = await db.attendance_today.get(person.id);
    const recordDate =
        rawToday?.date ??
        (rawToday?.last_scanned_at ? getLocalIsoDate(new Date(rawToday.last_scanned_at), schoolTz) : null);
    const attendanceToday = recordDate === dateStr ? rawToday : undefined;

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
    const checkoutStart = schedule?.checkout_start ?? '14:00:00';
    const graceMinutes = schoolInfo?.settings?.late_grace_period_minutes ?? 0;

    // 6. Classification: In vs Out
    let resultStatus: 'present' | 'late' | 'checkout' = 'present';
    let attendanceType: 'in' | 'out' = 'in';
    let lateMinutes = 0;
    let isEarlyCheckout = false;
    let earlyMinutes = 0;
    let message = 'Presensi Masuk Berhasil';

    const isExitExplicit = scanMode === 'exit';
    const isEntryExplicit = scanMode === 'entry';
    const hasAlreadyCheckedIn = Boolean(attendanceToday?.in_time);

    if (isExitExplicit || (hasAlreadyCheckedIn && timeStr > checkinEnd && !isEntryExplicit)) {
        // Prevent double checkout on the same day (no duplicate card or overwrite)
        if (attendanceToday?.out_time) {
            sound.playDuplicate();
            return {
                status: 'duplicate_ignored',
                message: `Presensi Pulang Hari Ini Sudah Tercatat (${formatIndonesianTime(attendanceToday.out_time, tzLabel)})`,
                person,
                timestamp: timeStr,
            };
        }

        // Check-Out
        attendanceType = 'out';
        resultStatus = 'checkout';

        if (timeStr < checkoutStart) {
            isEarlyCheckout = true;
            const curSec = timeStringToSeconds(timeStr);
            const outSec = timeStringToSeconds(checkoutStart);
            earlyMinutes = Math.max(0, Math.floor((outSec - curSec) / 60));

            // Do NOT write to attendance_today or outbox yet; require mandatory reason submission first!
            sound.playDuplicate();

            return {
                status: 'checkout',
                message: `Pulang Lebih Awal (${earlyMinutes} menit sebelum jadwal ${formatIndonesianTime(checkoutStart, tzLabel)}) — Wajib isi alasan`,
                person,
                attendance_type: 'out',
                late_minutes: 0,
                is_early_checkout: true,
                requires_early_reason: true,
                early_minutes: earlyMinutes,
                checkout_start: checkoutStart,
                pending_checkout: {
                    event_uuid: eventUuid,
                    iso_timestamp: isoTimestamp,
                    time_str: timeStr,
                    credential_hash: credentialHash,
                    raw_uid: rawUid ?? null,
                    scan_mode: scanMode,
                    is_manual: false,
                    in_time: attendanceToday?.in_time ?? null,
                    day_status: attendanceToday?.status ?? 'present',
                    late_minutes: attendanceToday?.late_minutes ?? 0,
                },
                timestamp: timeStr,
            };
        }

        message = 'Presensi Pulang Berhasil';
        sound.playCheckout();

        await db.attendance_today.put({
            person_id: person.id,
            date: dateStr,
            in_time: attendanceToday?.in_time ?? null,
            out_time: timeStr,
            status: attendanceToday?.status ?? 'present',
            late_minutes: attendanceToday?.late_minutes ?? 0,
            last_scanned_at: isoTimestamp,
        });
    } else {
        // Prevent double check-in on the same day if already checked in
        if (hasAlreadyCheckedIn) {
            sound.playDuplicate();
            return {
                status: 'duplicate_ignored',
                message: `Presensi Masuk Hari Ini Sudah Tercatat (${formatIndonesianTime(attendanceToday?.in_time, tzLabel)})`,
                person,
                timestamp: timeStr,
            };
        }

        // Check-In
        attendanceType = 'in';

        // Check if late
        if (timeStr > checkinCutoff) {
            const curSec = timeStringToSeconds(timeStr);
            const cutoffSec = timeStringToSeconds(checkinCutoff);
            const totalLateMinutes = Math.max(0, Math.floor((curSec - cutoffSec) / 60));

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
            date: dateStr,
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
        is_early_checkout: isEarlyCheckout,
        early_minutes: earlyMinutes,
        checkout_start: checkoutStart,
        outbox_event_uuid: eventUuid,
        timestamp: timeStr,
    };
}

/**
 * Commit a pending early checkout only after the mandatory reason has been submitted.
 */
export async function commitEarlyCheckout(
    person: PersonRecord,
    pending: PendingCheckoutData,
    earlyMinutes: number,
    checkoutStart: string,
    operatorNotes: string
): Promise<EvaluationResult> {
    sound.playCheckout();

    const schoolInfo = await getMeta<SchoolInfo>('school_info');
    const schoolTz = schoolInfo?.timezone || 'Asia/Jakarta';
    const tzLabel = getTimezoneLabel(schoolTz);

    await db.attendance_today.put({
        person_id: person.id,
        date: getLocalIsoDate(new Date(pending.iso_timestamp), schoolTz),
        in_time: pending.in_time,
        out_time: pending.time_str,
        status: pending.day_status,
        late_minutes: pending.late_minutes,
        last_scanned_at: pending.iso_timestamp,
    });

    await db.outbox.add({
        event_uuid: pending.event_uuid,
        device_timestamp: pending.iso_timestamp,
        credential_hash: pending.credential_hash,
        identifier_raw: pending.raw_uid,
        scan_mode: pending.scan_mode,
        is_manual: pending.is_manual,
        person_id: pending.person_id,
        operator_notes: operatorNotes,
        sync_status: 'pending',
        retry_count: 0,
        created_at: pending.iso_timestamp,
    });

    return {
        status: 'checkout',
        message: `Presensi Pulang Lebih Awal (${earlyMinutes} menit sebelum jadwal ${formatIndonesianTime(checkoutStart, tzLabel, true, schoolTz)})`,
        hint: operatorNotes,
        person,
        attendance_type: 'out',
        late_minutes: 0,
        is_early_checkout: true,
        early_minutes: earlyMinutes,
        checkout_start: checkoutStart,
        outbox_event_uuid: pending.event_uuid,
        timestamp: pending.time_str,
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
    const schoolInfo = await getMeta<SchoolInfo>('school_info');
    const schoolTz = schoolInfo?.timezone || 'Asia/Jakarta';
    const tzLabel = getTimezoneLabel(schoolTz);
    const graceMinutes = schoolInfo?.settings?.late_grace_period_minutes ?? schoolInfo?.late_grace_period_minutes ?? 0;

    const now = new Date();
    const dateStr = getLocalIsoDate(now, schoolTz);
    const timeStr = getLocalTimeString(now, schoolTz);
    const dayOfWeek = getIsoDayOfWeek(now, schoolTz);
    const isoTimestamp = now.toISOString();
    const eventUuid = crypto.randomUUID();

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

    const rawToday = await db.attendance_today.get(person.id);
    const recordDate =
        rawToday?.date ??
        (rawToday?.last_scanned_at ? getLocalIsoDate(new Date(rawToday.last_scanned_at), schoolTz) : null);
    const attendanceToday = recordDate === dateStr ? rawToday : undefined;

    let attendanceType: 'in' | 'out' = scanMode === 'exit' ? 'out' : 'in';
    if (scanMode === 'auto') {
        attendanceType = attendanceToday?.in_time ? 'out' : 'in';
    }

    let resultStatus: 'present' | 'late' | 'checkout' = 'present';
    let message = 'Presensi Masuk Tercatat (Manual)';
    let lateMinutes = 0;

    if (attendanceType === 'out') {
        const checkoutStart = schedule?.checkout_start ?? '14:00:00';
        if (timeStr < checkoutStart && !operatorNotes) {
            const curSec = timeStringToSeconds(timeStr);
            const outSec = timeStringToSeconds(checkoutStart);
            const earlyMinutes = Math.max(0, Math.floor((outSec - curSec) / 60));

            sound.playDuplicate();

            return {
                status: 'checkout',
                message: `Pulang Lebih Awal (${earlyMinutes} menit sebelum jadwal ${formatIndonesianTime(checkoutStart, tzLabel)}) — Wajib isi alasan`,
                person,
                attendance_type: 'out',
                late_minutes: 0,
                is_early_checkout: true,
                requires_early_reason: true,
                early_minutes: earlyMinutes,
                checkout_start: checkoutStart,
                pending_checkout: {
                    event_uuid: eventUuid,
                    iso_timestamp: isoTimestamp,
                    time_str: timeStr,
                    credential_hash: `MANUAL_PERSON_${person.id}`,
                    raw_uid: null,
                    scan_mode: scanMode,
                    is_manual: true,
                    person_id: person.id,
                    in_time: attendanceToday?.in_time ?? null,
                    day_status: attendanceToday?.status ?? 'present',
                    late_minutes: attendanceToday?.late_minutes ?? 0,
                },
                timestamp: timeStr,
            };
        }

        resultStatus = 'checkout';
        message = 'Presensi Pulang Tercatat (Manual)';
        sound.playSuccess();

        await db.attendance_today.put({
            person_id: person.id,
            date: dateStr,
            in_time: attendanceToday?.in_time ?? null,
            out_time: timeStr,
            status: attendanceToday?.status ?? 'present',
            late_minutes: attendanceToday?.late_minutes ?? 0,
            last_scanned_at: isoTimestamp,
        });
    } else {
        if (schedule?.checkin_cutoff && timeStr > schedule.checkin_cutoff) {
            const curSec = timeStringToSeconds(timeStr);
            const cutoffSec = timeStringToSeconds(schedule.checkin_cutoff);
            const totalLateMinutes = Math.max(0, Math.floor((curSec - cutoffSec) / 60));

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
            date: dateStr,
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
        is_early_checkout: isEarlyCheckout,
        early_minutes: earlyMinutes,
        checkout_start: checkoutStart,
        outbox_event_uuid: eventUuid,
        timestamp: timeStr,
    };
}
