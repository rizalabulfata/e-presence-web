export interface PersonRecord {
    id: number;
    name: string;
    type: 'student' | 'teacher' | 'staff';
    identifier_number: string;
    class_group_id: number | null;
    class_group_name: string | null;
    gender: 'male' | 'female';
    photo_url: string | null;
}

export interface IdentifierRecord {
    id: number;
    person_id: number;
    type: string;
    credential_hash: string;
    status?: string;
    template_data?: string | null;
    quality_score?: number | null;
}

export interface ScheduleRecord {
    id: number;
    school_id: number;
    name: string;
    day_of_week: number;
    checkin_start: string;
    checkin_cutoff: string;
    checkin_end: string;
    checkout_start: string;
    checkout_end: string;
    grade_id: number | null;
    class_group_id: number | null;
}

export interface CalendarRecord {
    id: number;
    date: string;
    type: 'regular' | 'holiday' | 'exam' | 'event';
    is_school_day: boolean;
    description: string | null;
}

export interface AttendanceTodayRecord {
    person_id: number;
    date?: string;
    in_time: string | null;
    out_time: string | null;
    status: string;
    late_minutes: number;
    last_scanned_at: string;
}

export interface OutboxRecord {
    id?: number;
    event_uuid: string;
    device_timestamp: string;
    credential_hash: string;
    identifier_raw?: string | null;
    scan_mode: 'auto' | 'entry' | 'exit';
    is_manual?: boolean;
    person_id?: number;
    operator_notes?: string | null;
    sync_status: 'pending' | 'syncing' | 'synced' | 'failed';
    retry_count: number;
    error_message?: string | null;
    created_at: string;
}

export interface OperatorSettings {
    pinHash: string | null;
    autoLockMinutes: number;
    isLocked: boolean;
}

export interface ClassAttendanceCount {
    classGroupId: number | null;
    className: string;
    totalStudents: number;
    arrivedCount: number;
    lateCount: number;
}

export interface MetaRecord {
    key: string;
    value: any;
}

export interface PendingCheckoutData {
    event_uuid: string;
    iso_timestamp: string;
    time_str: string;
    credential_hash: string;
    raw_uid: string | null;
    scan_mode: 'auto' | 'entry' | 'exit';
    is_manual?: boolean;
    person_id?: number;
    in_time: string | null;
    day_status: string;
    late_minutes: number;
}

export interface EvaluationResult {
    status:
        | 'present'
        | 'late'
        | 'checkout'
        | 'duplicate_ignored'
        | 'unknown_identifier'
        | 'card_suspended'
        | 'card_blocked'
        | 'card_unassigned'
        | 'holiday_ignored';
    message: string;
    hint?: string;
    raw_uid?: string;
    credential_hash?: string;
    person?: PersonRecord;
    attendance_type?: 'in' | 'out';
    late_minutes?: number;
    is_early_checkout?: boolean;
    requires_early_reason?: boolean;
    early_minutes?: number;
    checkout_start?: string;
    outbox_event_uuid?: string;
    pending_checkout?: PendingCheckoutData;
    timestamp: string;
}

export interface DeviceInfo {
    id: number;
    device_uuid: string;
    name: string;
    location: string | null;
}

export interface SchoolInfo {
    id: number;
    name: string;
    code: string;
    timezone: string;
    locale: string;
    rfid_pepper: string;
    settings: {
        debounce_minutes?: number;
        checkin_cutoff?: string;
        checkout_cutoff?: string;
        late_grace_period_minutes?: number;
        clock_drift_threshold_seconds?: number;
    };
}
