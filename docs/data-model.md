# Data Model (`school-epresence`)

Grounded in the live MariaDB `school-epresence-app` schema, 31 migrations (`database/migrations/`), 31 Eloquent models, and 5 PHP backed enums.

---

## 1. Multi-Tenancy & Deletion Guard Conventions

| Mechanism | Class / Pattern | Behavior |
|---|---|---|
| Tenant Base Model | `App\Domain\Shared\Models\TenantModel` | Abstract `Model`; uses `BelongsToSchool`, `HasFactory`; `$guarded = []`; defines `school(): BelongsTo(School::class)`, `schoolUnique()`, and `scopeForSchool($query, int $schoolId)`. |
| Auto-Scoping | `App\Domain\Shared\Concerns\BelongsToSchool` + `SchoolScope` | Registers global `SchoolScope` (`where(qualifyColumn('school_id'), CurrentSchool::get())` when non-null). Auto-sets `school_id` on `creating` if empty. Exposes `scopeWithoutSchoolScope()`. |
| Deletion Guard | `App\Domain\Shared\Concerns\PreventsDeletionWithRelations` | `preventDeleteRelations(): array<string, string>` blocks `deleting` with `CannotDeleteRecordException` if any relation `exists()`. `canBeDeleted()` is invoked globally by Filament `DeleteAction` & `DeleteBulkAction` hooks in `AppServiceProvider`. |
| Soft-Delete Uniqueness | Virtual `_not_deleted` column | Soft-deleted tables define `_not_deleted TINYINT NULL VIRTUAL AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END)` and include `_not_deleted` in composite `UNIQUE` indexes so soft-deleted rows do not block re-creation. |

---

## 2. Database Schema

### 2.1 Domain Tables (26 Tables)

| Table | Key Columns / Enums / Statuses | Foreign Keys | Unique & Notable Indexes | Soft Deletes |
|---|---|---|---|---|
| `schools` | `name`, `code`, `timezone` (`'Asia/Jakarta'`), `locale` (`'id'`), `rfid_pepper`, `settings` (json), `is_active` | — | `UNIQUE(code, _not_deleted)` | Yes (`_not_deleted`) |
| `academic_years` | `name`, `start_date`, `end_date`, `is_active` | `school_id → schools` (restrict) | `UNIQUE(school_id, name, _not_deleted)` | Yes (`_not_deleted`) |
| `semesters` | `name`, `order` (utinyint), `start_date`, `end_date`, `is_active` | `school_id → schools` (restrict), `academic_year_id → academic_years` (restrict) | `UNIQUE(academic_year_id, order, _not_deleted)` | Yes (`_not_deleted`) |
| `grades` | `level` (utinyint), `name` | `school_id → schools` (restrict) | `UNIQUE(school_id, level, _not_deleted)` | Yes (`_not_deleted`) |
| `class_groups` | `name`, `homeroom_teacher_id` (nullable **no DB FK constraint**) | `school_id → schools` (restrict), `academic_year_id → academic_years` (restrict), `grade_id → grades` (restrict) | `UNIQUE(academic_year_id, name, _not_deleted)` | Yes (`_not_deleted`) |
| `subjects` | `code` (50), `unique_code` (30, nullable), `name` (150), `default_teacher_id`, `is_active` | `school_id → schools` (restrict), `default_teacher_id → persons` (nullOnDelete) | `UNIQUE(school_id, code, _not_deleted)`, `UNIQUE(unique_code)` | Yes (`_not_deleted`) |
| `timetable_sessions` | `day_of_week` (1..7), `start_time`, `end_time`, `room` (100), `is_active` | `school_id → schools`, `academic_year_id → academic_years`, `class_group_id → class_groups`, `subject_id → subjects` (restrict); `teacher_id → persons` (nullOnDelete) | `INDEX(school_id, class_group_id, day_of_week)`, `INDEX(school_id, teacher_id, day_of_week)` | Yes (`_not_deleted`) |
| `persons` | `type` enum(`student`,`teacher`,`staff`), `identifier_number`, `name`, `nickname` (50), `gender` enum(`male`,`female`), `email`, `phone`, `status` enum(`active`,`graduated`,`transferred`,`inactive`), `photo_path` | `school_id → schools` (restrict), `user_id → users` (nullOnDelete), `class_group_id → class_groups` (nullOnDelete) | `UNIQUE(school_id, identifier_number, _not_deleted)`, `INDEX(school_id, type, status)` | Yes (`_not_deleted`) |
| `guardians` | `name`, `relationship` enum(`father`,`mother`,`guardian`), `address_preference` (30), `phone`, `email`, `address` | `school_id → schools` (restrict), `user_id → users` (nullOnDelete) | `INDEX(school_id, phone)` | Yes (`_not_deleted`) |
| `guardian_person` | `is_primary` (bool, default `true`), `timestamps` | `guardian_id → guardians` (restrict), `person_id → persons` (restrict) | `UNIQUE(guardian_id, person_id)` | No |
| `identifiers` | `type` enum(`rfid_card`,`barcode`,`qr_code`,`fingerprint`,`face`), `card_number` (50), `credential_hash`, `raw_preview`, `template_data` (longtext), `quality_score` (utinyint), `status` (varchar 30, default `'active'`), `status_reason` (255), `status_changed_at`, `assigned_at`, `registration_channel` (varchar 30, default `'admin'`), `revoked_at` | `school_id → schools` (restrict), `person_id → persons` (nullable, restrict), `assigned_by → users`, `status_changed_by → users`, `batch_id → card_batches` (nullOnDelete) | `UNIQUE(school_id, credential_hash, _not_deleted)`, `INDEX(school_id, person_id, status)`, `INDEX(school_id, card_number)` | Yes (`_not_deleted`) |
| `card_batches` | `name`, `quantity` (uint), `received_at` | `school_id → schools` (restrict), `created_by → users` (nullOnDelete) | `INDEX(school_id, name)` | Yes (`_not_deleted`) |
| `identifier_status_history` | `from_status` (30), `to_status` (30), `reason` (255), `actor_type`, `actor_id`, `channel` (30, default `'admin'`), `created_at` | `school_id → schools` (restrict), `identifier_id → identifiers` (restrict) | `INDEX(school_id, identifier_id, created_at)`, `INDEX(actor_type, actor_id)` | No |
| `card_reports` | `client_request_id`, `reason` (255), `status` enum(`open`,`resolved`), `resolved_at` | `school_id → schools`, `identifier_id → identifiers`, `reported_by_guardian_id → guardians` (restrict); `resolved_by → users` (nullOnDelete) | `UNIQUE(client_request_id)` | No |
| `devices` | `device_uuid`, `name`, `location`, `type` enum(`kiosk`,`handheld`,`mobile`), `status` enum(`online`,`offline`,`maintenance`), `token_hash`, `last_heartbeat_at`, `last_sync_at`, `client_version` | `school_id → schools` (restrict) | `UNIQUE(device_uuid, _not_deleted)`, `INDEX(school_id, status)` | Yes (`_not_deleted`) |
| `schedules` | `name`, `day_of_week` (1..7), `checkin_start`, `checkin_cutoff`, `checkin_end`, `checkout_start`, `checkout_end`, `is_active` | `school_id → schools` (restrict), `grade_id → grades` (nullOnDelete), `class_group_id → class_groups` (nullOnDelete) | `INDEX(school_id, day_of_week, is_active)` | Yes (`_not_deleted`) |
| `calendar_days` | `date`, `type` enum(`regular`,`holiday`,`exam`,`event`), `description`, `is_school_day` | `school_id → schools` (restrict), `academic_year_id → academic_years` (nullOnDelete), `custom_schedule_id → schedules` (nullOnDelete) | `UNIQUE(school_id, date)` | No |
| `attendance_events` | `client_event_id` (char 36), `credential_hash`, `scanned_at`, `received_at`, `device_drift_seconds`, `status` enum(`accepted`,`rejected`,`duplicate`), `reject_reason`, `source` enum(`kiosk`,`manual`,`mobile`), `raw_payload` (json), `created_at` | `school_id → schools` (restrict), `device_id → devices`, `person_id → persons`, `identifier_id → identifiers` (nullOnDelete) | `UNIQUE(school_id, client_event_id)`, `INDEX(school_id, scanned_at)`, `INDEX(school_id, person_id, scanned_at)` | No |
| `attendance_days` | `date`, `status` enum(`present`,`late`,`excused`,`sick`,`absent`), `in_time`, `out_time`, `late_minutes`, `early_departure_minutes`, `is_manual_override`, `notes` | `school_id → schools`, `person_id → persons` (restrict); `academic_year_id → academic_years`, `first_in_event_id → attendance_events`, `last_out_event_id → attendance_events` (nullOnDelete) | `UNIQUE(school_id, person_id, date)`, `INDEX(school_id, date, status)` | No |
| `attendance_adjustments` | `previous_status`, `new_status`, `reason`, `created_at` | `school_id → schools`, `attendance_day_id → attendance_days`, `adjusted_by_user_id → users` (restrict) | `INDEX(school_id, attendance_day_id)` | No |
| `session_attendances` | `date`, `status` (30), `source` (30, default `'derived_gate'`), `remarks` (255) | `school_id → schools`, `timetable_session_id → timetable_sessions`, `person_id → persons` (restrict); `marked_by_user_id → users`, `substitute_teacher_id → persons` (nullOnDelete) | `UNIQUE(timetable_session_id, person_id, date)`, `INDEX(school_id, date)`, `INDEX(school_id, person_id, date)` | No |
| `leave_requests` | `client_request_id` (char 36), `type` enum(`sick`,`excused`,`permit`), `start_date`, `end_date`, `reason`, `attachment_path`, `status` enum(`pending`,`approved`,`rejected`), `reviewed_at`, `rejection_reason` | `school_id → schools`, `person_id → persons` (restrict); `guardian_id → guardians`, `reviewed_by_user_id → users` (nullOnDelete) | `UNIQUE(school_id, client_request_id)`, `INDEX(school_id, person_id, status)` | **Schema has `deleted_at` + `_not_deleted`** (model omits `SoftDeletes`) |
| `anomalies` | `type` (`clock_drift`, `unknown_credential`, `impossible_travel`, `rapid_duplicate`), `severity` enum(`low`,`medium`,`high`,`critical`), `details` (json), `status` enum(`pending`,`investigating`,`resolved`,`dismissed`), `resolved_at`, `resolution_notes` | `school_id → schools` (restrict); `attendance_event_id → attendance_events`, `person_id → persons`, `device_id → devices`, `resolved_by_user_id → users` (nullOnDelete) | `INDEX(school_id, status)`, `INDEX(school_id, type)` | No |
| `announcements` | `title`, `content`, `target_type` enum(`all`,`grade`,`class`), `target_id`, `scheduled_at`, `published_at`, `status` enum(`draft`,`scheduled`,`sending`,`sent`,`cancelled`), `total_recipients`, `sent_count`, `failed_count` | `school_id → schools` (restrict), `created_by_user_id → users` (nullOnDelete) | `INDEX(school_id, status)`, `INDEX(school_id, published_at)` | Yes (`_not_deleted`) |
| `announcement_reads` | `read_at` | `announcement_id → announcements` (restrict), `guardian_id → guardians` (restrict) | `UNIQUE(announcement_id, guardian_id)` | No |
| `biometric_consents` | `scope` (30: `all`,`fingerprint`,`face`), `status` (30: `granted`,`revoked`), `granted_at`, `revoked_at`, `evidence_path`, `revoked_reason`, `ip_address`, `user_agent` | `school_id → schools`, `person_id → persons` (restrict); `guardian_id → guardians` (nullOnDelete) | `INDEX(school_id, person_id, status)`, `INDEX(school_id, guardian_id)` | No |
| `push_tokens` | `tokenable_type`, `tokenable_id`, `token`, `platform` enum(`android`,`ios`,`web`), `device_name`, `locale` (`'id'`), `is_active`, `last_used_at` | `school_id → schools` (restrict) | `UNIQUE(token)`, `INDEX(school_id, is_active)` | No |
| `notification_logs` | `recipient_type`, `recipient_id`, `title`, `body`, `payload` (json), `status` enum(`sent`,`failed`,`pruned`), `fcm_message_id`, `error_message`, `sent_at`, `created_at` | `school_id → schools` (restrict), `push_token_id → push_tokens` (nullOnDelete) | `INDEX(school_id, status, created_at)` | No |
| `sync_changes` | `entity_type`, `entity_id`, `operation` enum(`created`,`updated`,`deleted`), `payload` (json), `created_at` | `school_id → schools` (restrict) | `INDEX(school_id, id)` | No |
| `audit_logs` | `event`, `auditable_type`, `auditable_id`, `old_values` (json), `new_values` (json), `ip_address` (45), `user_agent`, `created_at` | `school_id → schools` (restrict), `user_id → users` (nullOnDelete) | `INDEX(school_id, created_at)` | No |
| `login_appearance_settings` | `theme` (varchar, default `'classic'`), `options` (json) — platform singleton (`id = 1`) | `updated_by → users` (nullOnDelete) | `PRIMARY(id)` | No |

### 2.2 Auth, RBAC & Infrastructure Tables

- **`users`**: `school_id` (nullable FK → `schools`), `name`, `email`, `role` (`'school_admin'`), `phone`, `locale` (`'id'`), `address_preference`, `is_active` (`true`), `last_login_at`, `password`, `deleted_at` + `_not_deleted`, `UNIQUE(email, _not_deleted)`, `INDEX(school_id, role)`.
- **Spatie Permission (Teams Mode on `school_id`)**: `permissions`, `roles` (`school_id`, `name`, `guard_name`, `is_system`, `description`, `order`), `model_has_permissions`, `model_has_roles`, `role_has_permissions`.
- **Sanctum / Laravel**: `personal_access_tokens`, `notifications` (UUID PK), `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`.

---

## 3. Eloquent Models & API Exposure (31 Models)

| Model | Table | `TenantModel` | `SoftDeletes` | Casts | Key Relationships | `/api/v1/*` Exposure |
|---|---|---|---|---|---|---|
| `App\Models\User` | `users` | No | Yes | `email_verified_at:datetime`, `last_login_at:datetime`, `password:hashed`, `is_active:boolean` | `belongsTo(School)`, `hasOne(Person)`, `hasOne(Guardian)`, custom team-aware `morphToMany(Role)` | `GET/PUT /me*`, `/operator/login`, `/auth/*`, `/scanner/pair` |
| `School` (`Tenancy`) | `schools` | No | Yes | `settings:array`, `is_active:boolean` | `hasMany(User)`, `hasMany(Person)`, `hasMany(AcademicYear)` | `GET /me`, `POST /scanner/pair`, `GET /scanner/bootstrap`, `/parent/children`, `/parent/consents` |
| `AcademicYear` (`Academic`) | `academic_years` | Yes | Yes | `is_active:boolean`, `start_date:date`, `end_date:date` | `hasMany(Semester)`, `hasMany(ClassGroup)`, `hasMany(TimetableSession)` | Not exposed |
| `Semester` (`Academic`) | `semesters` | Yes | Yes | `is_active:boolean`, `order:integer`, `start_date:date`, `end_date:date` | `belongsTo(AcademicYear)` | Not exposed |
| `Grade` (`Academic`) | `grades` | Yes | Yes | `level:integer` | `hasMany(ClassGroup)` | Indirect (`GET /parent/announcements`) |
| `ClassGroup` (`Academic`) | `class_groups` | Yes | Yes | — | `belongsTo(AcademicYear)`, `belongsTo(Grade)`, `belongsTo(Person, homeroom_teacher_id)`, `hasMany(Person, students)`, `hasMany(TimetableSession)` | `/parent/children`, `/parent/consents`, `/scanner/bootstrap`, `/scanner/registration/candidates`, `/teacher/sessions*` |
| `Subject` (`Academic`) | `subjects` | Yes | Yes | `is_active:boolean` | `belongsTo(Person, default_teacher_id)`, `hasMany(TimetableSession, sessions)` | `/teacher/sessions*` (also web `/scan/{code}`) |
| `TimetableSession` (`Academic`) | `timetable_sessions` | Yes | Yes | `day_of_week:integer`, `is_active:boolean` | `belongsTo(AcademicYear)`, `belongsTo(ClassGroup)`, `belongsTo(Subject)`, `belongsTo(Person, teacher_id)`, `hasMany(SessionAttendance, attendances)` | `GET /teacher/sessions`, `GET /teacher/sessions/{id}/roster`, `POST /teacher/sessions/{id}/roll-call` |
| `Person` (`Roster`) | `persons` | Yes | Yes | — | `belongsTo(ClassGroup)`, `belongsTo(User)`, `belongsToMany(Guardian)`, `hasMany(Identifier, cards)`, `hasOne(Identifier, activeCard)`, `hasMany(AttendanceDay)`, `hasMany(AttendanceEvent)`, `hasMany(LeaveRequest)`, `hasMany(SessionAttendance)` | `/me`, `/parent/children*`, `/staff/attendance`, `/scanner/bootstrap`, `/scanner/registration/*`, `/teacher/sessions*` |
| `Guardian` (`Roster`) | `guardians` | Yes | Yes | — | `belongsTo(User)`, `belongsToMany(Person)`, `morphMany(PushToken, tokenable)` | `/me`, `/auth/*`, auth context for `/parent/*` |
| `Identifier` (`Roster`) | `identifiers` | Yes | Yes | `assigned_at:datetime`, `revoked_at:datetime`, `status_changed_at:datetime`, `quality_score:integer` | `belongsTo(Person)`, `belongsTo(User, assigned_by)`, `belongsTo(User, status_changed_by)`, `belongsTo(CardBatch, batch_id)`, `hasMany(IdentifierStatusHistory, statusHistories)`, `hasMany(CardReport, reports)` | `/scanner/bootstrap`, `/scanner/registration/assign`, `/parent/children/{id}/cards*` |
| `CardBatch` (`Card`) | `card_batches` | Yes | Yes | `received_at:datetime`, `quantity:integer` | `belongsTo(User, created_by)`, `hasMany(Identifier, batch_id)` | Not exposed |
| `CardReport` (`Card`) | `card_reports` | Yes | No | `resolved_at:datetime` | `belongsTo(Identifier)`, `belongsTo(Guardian, reported_by_guardian_id)`, `belongsTo(User, resolved_by)` | `POST /parent/children/{id}/cards/report-lost` |
| `IdentifierStatusHistory` (`Card`) | `identifier_status_history` | Yes (`$timestamps=false`) | No | `created_at:datetime` | `belongsTo(Identifier)`, `morphTo(actor)` | Written via `CardService` |
| `Device` (`Device`) | `devices` | Yes | Yes | `last_heartbeat_at:datetime`, `last_sync_at:datetime` | `hasMany(AttendanceEvent)` | `/scanner/pair`, `/scanner/heartbeat`, `/device/status`, auth for `/scanner/*` |
| `Schedule` (`Attendance`) | `schedules` | Yes | Yes | `is_active:boolean`, `day_of_week:integer` | `belongsTo(Grade)`, `belongsTo(ClassGroup)` | `GET /scanner/bootstrap` |
| `CalendarDay` (`Attendance`) | `calendar_days` | Yes | No | `date:date`, `is_school_day:boolean` | `belongsTo(AcademicYear)`, `belongsTo(Schedule, custom_schedule_id)` | `GET /scanner/bootstrap` |
| `AttendanceEvent` (`Attendance`) | `attendance_events` | Yes (`$timestamps=false`) | No | `scanned_at:datetime`, `received_at:datetime`, `created_at:datetime`, `device_drift_seconds:integer`, `raw_payload:array` | `belongsTo(Device)`, `belongsTo(Person)`, `belongsTo(Identifier)` | `POST /scanner/events/batch`, gate name in `GET /parent/children/{id}/today` |
| `AttendanceDay` (`Attendance`) | `attendance_days` | Yes | No | `date:date`, `in_time:datetime`, `out_time:datetime`, `late_minutes:integer`, `early_departure_minutes:integer`, `is_manual_override:boolean` | `belongsTo(Person)`, `belongsTo(AcademicYear)`, `belongsTo(AttendanceEvent, first_in_event_id)`, `belongsTo(AttendanceEvent, last_out_event_id)`, `hasMany(AttendanceAdjustment)` | `/scanner/bootstrap`, `/parent/children/{id}/today`, `/parent/children/{id}/attendance`, `/parent/updates`, `/staff/attendance` |
| `AttendanceAdjustment` (`Attendance`) | `attendance_adjustments` | Yes (`$timestamps=false`) | No | `created_at:datetime` | `belongsTo(AttendanceDay)`, `belongsTo(User, adjusted_by_user_id)` | Not exposed |
| `SessionAttendance` (`Attendance`) | `session_attendances` | Yes | No | `date:date` | `belongsTo(TimetableSession)`, `belongsTo(Person)`, `belongsTo(User, marked_by_user_id)`, `belongsTo(Person, substitute_teacher_id)` | `GET /teacher/sessions/{id}/roster`, `POST /teacher/sessions/{id}/roll-call` |
| `LeaveRequest` (`Attendance`) | `leave_requests` | Yes | **No** *(mismatch: DB has `deleted_at`)* | `start_date:date`, `end_date:date`, `reviewed_at:datetime` | `belongsTo(Person)`, `belongsTo(Guardian)`, `belongsTo(User, reviewed_by_user_id)` | `GET/POST /parent/leave-requests`, `DELETE /parent/leave-requests/{id}`, `GET /parent/updates` |
| `Anomaly` (`Attendance`) | `anomalies` | Yes | No | `details:array`, `resolved_at:datetime` | `belongsTo(AttendanceEvent)`, `belongsTo(Person)`, `belongsTo(Device)`, `belongsTo(User, resolved_by_user_id)` | Created internally on `POST /scanner/events/batch` |
| `Announcement` (`Communication`) | `announcements` | Yes | Yes | `scheduled_at:datetime`, `published_at:datetime`, `total_recipients:integer`, `sent_count:integer`, `failed_count:integer` | `belongsTo(User, created_by_user_id)`, `hasMany(AnnouncementRead, reads)`, `belongsToMany(Guardian, announcement_reads)` | `GET /parent/announcements` |
| `AnnouncementRead` (`Communication`) | `announcement_reads` | No (`$timestamps=false`) | No | `read_at:datetime` | `belongsTo(Announcement)`, `belongsTo(Guardian)` | `POST /parent/announcements/{id}/read`, `GET /parent/announcements` |
| `BiometricConsent` (`Biometrics`) | `biometric_consents` | Yes | No | `granted_at:datetime`, `revoked_at:datetime` | `belongsTo(Person)`, `belongsTo(Guardian)` | `GET /parent/consents`, `POST/DELETE /parent/consents/{id}` |
| `PushToken` (`Notification`) | `push_tokens` | Yes | No | `is_active:boolean`, `last_used_at:datetime` | `morphTo(tokenable)`, `hasMany(NotificationLog, logs)` | `POST/DELETE /parent/devices`, `POST /scanner/push-token` |
| `NotificationLog` (`Notification`) | `notification_logs` | Yes (`$timestamps=false`) | No | `payload:array`, `sent_at:datetime`, `created_at:datetime` | `belongsTo(PushToken)`, `morphTo(recipient)` | Not exposed |
| `SyncChange` (`Sync`) | `sync_changes` | Yes (`$timestamps=false`) | No | `payload:array`, `created_at:datetime` | `belongsTo(School)` | `GET /scanner/sync`, cursor in `GET /scanner/bootstrap` |
| `AuditLog` (`Audit`) | `audit_logs` | Yes (`$timestamps=false`) | No | `old_values:array`, `new_values:array`, `created_at:datetime` | `belongsTo(User)`, `morphTo(auditable)` | Not exposed |
| `LoginAppearanceSetting` (`LoginAppearance`) | `login_appearance_settings` | No (singleton `id=1`) | No | `theme:LoginTheme`, `options:array` | `belongsTo(User, updated_by)` | Not exposed |

---

## 4. PHP Backed Enums (5 Enums in `app/Domain/*/Enums/`)

| Enum | Cases & String Values | Notes |
|---|---|---|
| `RoleEnum` (`Authorization`) | `SuperAdmin='super_admin'` (order 1), `Foundation='foundation'` (2), `SchoolAdmin='school_admin'` (3), `Staff='staff'` (4), `HomeroomTeacher='homeroom_teacher'` (5), `Guardian='guardian'` (6) | `panelEligibleRoles()` excludes `Guardian`. |
| `ApiPermission` (`Authorization`) | `user.assign_roles`, `role.manage_system`, `identifier.{assign,replace,block,reinstate,retire,rapid_enrol,import,lookup_owner}`, `api.me.{view,preferences.update}`, `api.parent.{children.view,leave.create,cards.view,cards.report}`, `api.teacher.{rollcall.view,rollcall.record}`, `api.staff.self.view`, `api.operator.{manual_mark,register_card}` | 21 cases registered in `filament-shield.php`. |
| `IdentifierStatus` (`Card`) | `Unassigned='unassigned'`, `Active='active'`, `Suspended='suspended'`, `Blocked='blocked'`, `Replaced='replaced'`, `Retired='retired'` | Implements Filament `HasColor`, `HasLabel`. |
| `CardChannel` (`Card`) | `Admin='admin'`, `Kiosk='kiosk'`, `Import='import'`, `Rapid='rapid'`, `ParentReport='parent_report'`, `System='system'` | Implements Filament `HasLabel`. |
| `LoginTheme` (`LoginAppearance`) | `Classic='classic'`, `Retro='retro'`, `Animated='animated'`, `Modern='modern'` | Only enum cast directly on a model (`LoginAppearanceSetting`). |

---

## 5. Core Entity Relationships Overview

```mermaid
erDiagram
    School ||--o{ AcademicYear : has
    School ||--o{ Grade : has
    School ||--o{ Person : has
    School ||--o{ Guardian : has
    School ||--o{ Device : has
    School ||--o{ Schedule : has
    AcademicYear ||--o{ Semester : has
    AcademicYear ||--o{ ClassGroup : has
    Grade ||--o{ ClassGroup : has
    ClassGroup ||--o{ Person : "students"
    ClassGroup ||--o{ TimetableSession : has
    Subject ||--o{ TimetableSession : has
    Guardian }o--o{ Person : "guardian_person"
    Person ||--o{ Identifier : "cards"
    CardBatch ||--o{ Identifier : contains
    Identifier ||--o{ IdentifierStatusHistory : tracks
    Identifier ||--o{ CardReport : reports
    Person ||--o{ AttendanceDay : has
    Person ||--o{ AttendanceEvent : scans
    Device ||--o{ AttendanceEvent : captures
    Person ||--o{ LeaveRequest : requests
    Person ||--o{ BiometricConsent : consents
    TimetableSession ||--o{ SessionAttendance : records
    Announcement ||--o{ AnnouncementRead : tracked_by
```
