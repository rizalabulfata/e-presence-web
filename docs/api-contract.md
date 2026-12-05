# API Contract (`/api/v1`)

Grounded in `routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/Api/*`, and `app/Http/Middleware/*`.
Companion mobile app: [`../school-epresence-mobile`](../school-epresence-mobile) (`App\Services\SchoolApiClient`).

---

## 1. Global Configuration, Auth, Rate Limits & Errors

- **Base Path**: `/api/v1` (**42 routes**, none with named routes).
- **Global `api` Middleware (`bootstrap/app.php`)**:
  1. `AddSchoolLogContextMiddleware` — attaches `school_id` to `Log::withContext()`.
  2. `SetCurrentSchoolFromUser` — sets `CurrentSchool` (and Spatie team ID) from `user.school_id` or `super_admin` session.
  3. `SetLocale` — sets `id` | `en` from `user.locale` > session > cookie > `Accept-Language` > `school.locale` > `'id'`.
- **Auth Schemes**:
  - **Sanctum Bearer (`auth:sanctum`)**: `Authorization: Bearer <token>`. Guard `web`, no global expiration (operator tokens expire in 8h).
  - **Device Token (`auth.device` / `EnsureDeviceAuthenticated`)**: `Authorization: Bearer <scn_...>` (checked first) or `X-Device-Token: <scn_...>`. Verified via SHA-256 against `devices.token_hash` (rejects missing/revoked/`maintenance`). Sets `CurrentSchool`, updates `last_heartbeat_at = now()`, `status = 'online'`.
  - **Dual Auth (`resolveOperatorAndDevice` on `/scanner/registration/*`)**: Authenticated device (`auth.device`) + Sanctum operator token in `X-Operator-Token` (or `Authorization: Bearer` if device uses `X-Device-Token`). Requires `api.operator.register_card`, `operator:scan`, `identifier.assign`, or admin role, and matching `school_id`.
- **Permission Middleware (`permission` / `RequireApiPermission`)**:
  - Rejects inactive users (`403`), bypasses `super_admin`, checks Spatie permission, and falls back to legacy role/token ability checks (`api.parent.*`, `api.teacher.*`, `api.staff.*`, `api.operator.*`).
  - Log-only bypass if `API_PERMISSION_LOG_ONLY=true`.
- **Version Enforcement (`version.enforce` / `EnforceMinimumAppVersion`)**:
  - Reads `X-App-Version` / `X-Client-Version`. If `< 1.0.0`, returns `426`. Always appends `X-Min-App-Version: 1.0.0` and `X-Server-Version`.
- **Rate Limiters (`AppServiceProvider`, tenant-prefixed `school_rl:{schoolId}:*`)**:
  - `login`: **5 / min** (`email` or IP)
  - `otp`: **3 / min** (`phone` or IP)
  - `device-ingest`: **120 / min** (`X-Device-Token` or IP)
  - `parent-api`: **60 / min** (`user.id` or IP)
- **Standard Error Shapes**:
  - `401`: `{"message": "Unauthenticated."}` (or `"Unauthenticated device."` / `"Device unauthorized or revoked."`)
  - `403` (Sanctum ability): `{"message": "Invalid ability provided."}`
  - `403` (`RequireApiPermission`): `{"code": "permission_denied", "message": "Anda tidak memiliki izin untuk melakukan tindakan ini.", "required": "<perm>"}`
  - `422` (Validation): `{"message": "...", "errors": {"field": ["..."]}}`
  - `422` (`UniqueConstraintViolationException`): `{"message": "...", "error_code": "DUPLICATE_ENTRY"}`
  - `426`: `{"message": "...", "min_version": "1.0.0", "current_version": "..."}`
  - `429`: `{"message": "Too Many Attempts."}`

---

## 2. Route Summary (All 42 Endpoints)

| Method | Path (`/api/v1/...`) | Auth / Middleware | Rate Limit | Mobile App Used? |
|---|---|---|---|---|
| `GET` | `/me` | `auth:sanctum` | — | Defined, unused |
| `PUT` | `/me/preferences` | `auth:sanctum` | — | **Yes** |
| `POST` | `/operator/login` | Public | `login` (5/m) | No |
| `POST` | `/operator/manual-mark` | `auth:sanctum`, `permission:api.operator.manual_mark` | — | No (stub) |
| `POST` | `/auth/login` | Public | `login` (5/m) | **Yes** |
| `POST` | `/auth/otp/request` | Public | `otp` (3/m) | No |
| `POST` | `/auth/otp/verify` | Public | `login` (5/m) | No |
| `POST` | `/scanner/pair` | Public (operator creds) | `login` (5/m) | No |
| `GET` | `/scanner/time` | Public | — | No |
| `GET` | `/scanner/bootstrap` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `GET` | `/scanner/sync` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `POST` | `/scanner/events/batch` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `POST` | `/scanner/heartbeat` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `POST` | `/scanner/push-token` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `GET` | `/scanner/registration/candidates` | `auth.device`, `version.enforce` + `X-Operator-Token` | `device-ingest` (120/m) | No |
| `POST` | `/scanner/registration/assign` | `auth.device`, `version.enforce` + `X-Operator-Token` | `device-ingest` (120/m) | No |
| `GET` | `/device/status` | `auth.device`, `version.enforce` | `device-ingest` (120/m) | No |
| `POST` | `/scanner/token` | Public (legacy Phase-0) | — | No |
| `POST` | `/scanner/ingest` | `auth:sanctum`, `ability:scanner:ingest` (legacy) | — | No |
| `GET` | `/admin/protected` | `auth:sanctum`, `ability:admin:access` | — | No |
| `GET` | `/parent/protected` | `auth:sanctum`, `ability:parent:access` | — | No |
| `GET` | `/parent/children` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/children/{id}/today` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/children/{id}/schedule` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/children/{id}/attendance` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/updates` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `POST` | `/parent/leave-requests` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.leave.create` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/leave-requests` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `DELETE` | `/parent/leave-requests/{id}` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.leave.create` | `parent-api` (60/m) | No |
| `POST` | `/parent/devices` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | Defined, unused |
| `DELETE` | `/parent/devices` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | Path mismatch |
| `GET` | `/parent/announcements` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `POST` | `/parent/announcements/{id}/read` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/consents` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `POST` | `/parent/consents/{id}` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `DELETE` | `/parent/consents/{id}` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view` | `parent-api` (60/m) | **Yes** |
| `GET` | `/parent/children/{id}/cards` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.cards.view` | `parent-api` (60/m) | **Yes** |
| `POST` | `/parent/children/{id}/cards/report-lost` | `auth:sanctum`, `ability:parent:access`, `permission:api.parent.cards.report` | `parent-api` (60/m) | **Yes** |
| `POST` | `/parent/children/{id}/cards/reinstate` | `auth:sanctum`, `ability:parent:access` | `parent-api` (60/m) | No (always 403) |
| `GET` | `/staff/attendance` | `auth:sanctum`, `permission:api.staff.self.view` | — | **Yes** |
| `GET` | `/teacher/sessions` | `auth:sanctum`, `permission:api.teacher.rollcall.view` | — | No |
| `GET` | `/teacher/sessions/{id}/roster` | `auth:sanctum`, `permission:api.teacher.rollcall.view` | — | No |
| `POST` | `/teacher/sessions/{id}/roll-call` | `auth:sanctum`, `permission:api.teacher.rollcall.record` | — | No |

---

## 3. Endpoint Specifications

### A. User Profile & Preferences (`MeApiController`)

- **`GET /api/v1/me`**
  - **200**: `{"user": {"id", "name", "email", "phone", "locale", "address_preference", "is_active"}, "roles": ["..."], "capabilities": ["..."], "person": {"id", "name", "type", "identifier_number"}|null, "guardian": {"id", "name", "phone"}|null, "school": {"id", "name", "code", "locale", "timezone"}|null, "locale": "id|en"}`
- **`PUT /api/v1/me/preferences`**
  - **Body**: `locale` (`nullable|string|in:id,en`), `address_preference` (`nullable|string|max:50`).
  - **200**: `{"message": "...", "locale": "id|en|null", "address_preference": "string"}` (updates `users` and linked `guardians.address_preference`).

### B. Operator Kiosk (`routes/api.php` Closures)

- **`POST /api/v1/operator/login`** (`throttle:login`)
  - **Body**: `email` (`required|email`), `password` (`required|string`).
  - **200**: `{"token": "...", "user": {"id", "name", "email"}, "abilities": [...], "expires_at": "ISO-8601 (+8h)"}`.
  - **Errors**: `401` invalid/inactive, `403` `permission_denied` if no kiosk permissions/role.
- **`POST /api/v1/operator/manual-mark`** (`permission:api.operator.manual_mark`)
  - **Body**: `person_id` (`required|integer`), `direction` (`nullable|in:in,out`), `timestamp` (`nullable|date`), `note` (`nullable|string|max:255`).
  - **200**: `{"status": "marked", "message": "...", "data": {"person_id", "is_manual": true, "operator_id", "direction", "timestamp", "note"}}`.
  - **Note**: Stub closure — injects `EventIngestService` but does not invoke it or write to DB. Real manual marks use `POST /scanner/events/batch` (`is_manual: true`).

### C. Guardian Authentication (`routes/api.php` Closures)

- **`POST /api/v1/auth/login`** (`throttle:login`)
  - **Body**: `phone` (`nullable|string`), `email` (`nullable|email`), `password` (`nullable|string`), `otp` (`nullable|string`, ignored).
  - **Behavior**: Looks up `User` by `email` or `phone`; falls back to `Guardian::withoutSchoolScope()->where('phone', ...)` and auto-provisions `User` (`guardian-{digits}@parent.local`, `role: 'guardian'`). **Note**: omitting `password` skips `Hash::check()`.
  - **200**: `{"token": "...", "user": {"id", "name", "role", "phone", "email"}, "abilities": ["parent:access", "leave:create"]}`.
  - **Errors**: `404` account not found, `401` wrong password.
- **`POST /api/v1/auth/otp/request`** (`throttle:otp`)
  - **Body**: `phone` (`required|string`).
  - **200**: `{"message": "OTP sent successfully"}` (6-digit OTP cached 300s, sent via `LogOtpProvider`).
- **`POST /api/v1/auth/otp/verify`** (`throttle:login`)
  - **Body**: `phone` (`required|string`), `code` (`required|string|size:6`). Max 3 attempts.
  - **200**: `{"token": "...", "user": {"id", "name", "role"}, "abilities": ["parent:access", "leave:create"]}`. **422**: `{"message": "Invalid or expired OTP."}`.

### D. Public Scanner Endpoints (`ScannerApiController`)

- **`POST /api/v1/scanner/pair`** (`throttle:login`)
  - **Body**: `operator_email` (`required|email`), `operator_password` (`required|string`), `device_uuid` (`required|string|max:100`), `name` (`required|string|max:255`), `location` (`nullable|string|max:255`), `client_version` (`nullable|string|max:50`).
  - **200**: `{"message": "...", "token": "scn_<48>", "device": {"id", "device_uuid", "name", "location"}, "school": {"id", "name", "code", "timezone", "locale", "rfid_pepper", "settings"}}`.
  - **Errors**: `401` invalid creds, `403` lacks pairing permission, `404` school not found.
- **`GET /api/v1/scanner/time`**
  - **200**: `{"server_time": "ISO-8601", "unix_ms": 1700000000000}`.

### E. Authenticated Scanner Pipeline (`auth.device`, `throttle:device-ingest`, `version.enforce`)

- **`GET /api/v1/scanner/bootstrap`**
  - **200**: `{"school": {...}, "persons": [...], "identifiers": [...], "schedules": [...], "calendar": [...], "attendance_today": {<person_id>: {...}}, "cursor": int, "server_time": "ISO-8601"}`.
- **`GET /api/v1/scanner/sync`**
  - **Query**: `cursor` (int, default `0`), `limit` (int, default `100`, max `200`).
  - **200**: `{"changes": [{"id", "school_id", "entity_type", "entity_id", "operation", "payload", "created_at"}], "cursor": int, "has_more": bool, "server_time": "ISO-8601"}`.
- **`POST /api/v1/scanner/events/batch`**
  - **Body**: `events` (`required|array|min:1|max:50`), each with `event_uuid` (`required|string`), `device_timestamp` (`required|string`), `credential_hash` (`nullable|string`), `identifier_raw` (`nullable|string`), `scan_mode` (`nullable|string`), `is_manual` (`nullable|boolean`), `person_id` (`nullable|integer`), `operator_notes` (`nullable|string|max:255`).
  - **200**: `{"results": [{"event_uuid", "status": "accepted|rejected|duplicate|error", "is_idempotent_replay", "reject_reason", "person", "clock_drift_detected": false, "clock_drift_seconds"}], "server_time": "ISO-8601"}`.
  - **Side Effects**: Upserts `attendance_events` & `attendance_days`, detects anomalies (`AnomalyDetectionService`), alerts admin on unknown-card threshold, broadcasts `AttendanceRecorded`, queues `SendAttendancePushNotificationListener` → `SendPushNotificationJob`.
- **`POST /api/v1/scanner/heartbeat`**
  - **Body**: `app_version` (optional string). **200**: `{"status": "ok", "device_id": int, "server_time": "ISO-8601"}`.
- **`POST /api/v1/scanner/push-token`**
  - **Body**: `token` (`required|string`), `platform` (`nullable|string|in:web,android,ios`). **200**: `{"message": "..."}`.
- **`GET /api/v1/scanner/registration/candidates`** *(Dual Auth: device + `X-Operator-Token`)*
  - **Query**: `q` (min 2 chars). **200**: `{"candidates": [{"id", "name", "identifier_number", "type", "class_name", "has_active_card", "active_card_number"}]}`.
- **`POST /api/v1/scanner/registration/assign`** *(Dual Auth: device + `X-Operator-Token`)*
  - **Body**: `person_id` (`required|integer`), `raw_uid` (`required|string|min:4`), `card_number` (`nullable|string|max:50`), `client_request_id` (`nullable|string|max:100`).
  - **201 / 200 (replay)**: `{"status": "success", "message", "identifier_id", "card_number", "raw_preview", "assigned_at", "person": {"id", "name", "type"}}`.
  - **Errors**: `404` person not found, `409` `card_duplicate`, `422` `person_has_active_card`.
- **`GET /api/v1/device/status`**
  - **200**: `{"status": "authenticated", "device_uuid", "name", "school_id"}`.

### F. Legacy / Phase-0 Prototype Endpoints (`routes/api.php`)

- **`POST /api/v1/scanner/token`**: Body `device_id`, `pin` (`required|string`). Auto-creates `device-{device_id}@scanner.local` user and returns Sanctum token (`scanner:ingest`, `scanner:sync`).
- **`POST /api/v1/scanner/ingest`** (`ability:scanner:ingest`): Returns `{"status": "acknowledged", "events_count": int, "timestamp": "ISO-8601"}` (no DB write).
- **`GET /api/v1/admin/protected`** (`ability:admin:access`): Returns `{"status": "admin_ok"}`.
- **`GET /api/v1/parent/protected`** (`ability:parent:access`): Returns `{"status": "parent_ok"}`.

### G. Parent Mobile Endpoints (`ParentApiController`, `auth:sanctum`, `ability:parent:access`, `throttle:parent-api`)

*(Note: `getGuardians()` auto-links matching `guardians.user_id` by `phone`/`email` on access.)*

- **`GET /api/v1/parent/children`** (`api.parent.children.view`) → **200**: `{"children": [{"id", "name", "type", "identifier_number", "gender", "photo_url", "status", "is_primary", "class_group": {"id","name"}|null, "school": {"id","name","code"}|null}]}`.
- **`GET /api/v1/parent/children/{id}/today`** (`api.parent.children.view`) → **200**: `{"child": {"id","name","identifier_number"}, "date": "YYYY-MM-DD", "attendance": {"status", "in_time", "out_time", "late_minutes", "early_departure_minutes", "notes", "in_gate", "out_gate"}, "subject_attendances": [{"session_id", "subject_id", "subject_code", "subject_name", "teacher_name", "substitute_teacher_name", "start_time", "end_time", "room", "status", "source", "remarks", "recorded_at"}]}`.
- **`GET /api/v1/parent/children/{id}/schedule`** (`api.parent.children.view`) → **200**: `{"child": {"id","name","identifier_number","class_group"}, "today": "YYYY-MM-DD", "today_day_of_week": int, "sessions": [{"session_id", "day_of_week", "subject_id", "subject_code", "subject_name", "teacher_name", "substitute_teacher_name", "start_time", "end_time", "room", "today_status", "today_source", "today_remarks", "today_recorded_at"}]}`.
- **`GET /api/v1/parent/children/{id}/attendance`** (`api.parent.children.view`) → **Query**: `from`, `to` (`YYYY-MM-DD`, default current month). **200**: `{"from", "to", "summary": {"total_days", "present_count", "late_count", "sick_count", "excused_count", "absent_count"}, "records": [{"date", "status", "in_time", "out_time", "late_minutes", "early_departure_minutes", "notes"}]}`.
- **`GET /api/v1/parent/updates`** (`api.parent.children.view`) → **Query**: `since` (default `-7 days`). **200**: `{"attendances": [...], "leaves": [...], "server_time": "ISO-8601"}`.
- **`POST /api/v1/parent/leave-requests`** (`api.parent.leave.create`) → **Body (JSON/multipart)**: `person_id` (`required|integer`), `client_request_id` (`nullable|string`), `type` (`required|in:sick,excused,permit`), `start_date` (`required|date`), `end_date` (`required|date|after_or_equal:start_date`), `reason` (`required|string|max:1000`), `attachment` (`nullable|file|mimes:jpg,jpeg,png,pdf|max:4096`). **201 / 200 (replay)**: `{"message", "leave_request": {...}}`.
- **`GET /api/v1/parent/leave-requests`** (`api.parent.children.view`) → **200**: `{"leave_requests": [{..., "person": {"id","name","identifier_number"}}]}`.
- **`DELETE /api/v1/parent/leave-requests/{id}`** (`api.parent.leave.create`) → **200**: `{"message": "..."}`. **404** not found; **422** if `status !== 'pending'`.
- **`POST /api/v1/parent/devices`** (`api.parent.children.view`) → **Body**: `token` (`required|string`), `platform` (`required|in:android,ios,web`), `device_name` (`nullable|string|max:255`), `locale` (`nullable|string|max:10`). **200**: `{"message": "..."}`.
- **`DELETE /api/v1/parent/devices`** (`api.parent.children.view`) → **Body**: `token` (`required|string`). **200**: `{"message": "..."}`.
- **`GET /api/v1/parent/announcements`** (`api.parent.children.view`) → **200**: `{"data": [{"id", "title", "content", "target_type", "published_at", "is_read"}]}` (max 30 `sent` items).
- **`POST /api/v1/parent/announcements/{id}/read`** (`api.parent.children.view`) → **200**: `{"success": true, "read_at": "ISO-8601"}`.
- **`GET /api/v1/parent/consents`** (`api.parent.children.view`) → **200**: `{"data": [{"child_id", "name", "identifier_number", "class_name", "school", "consent": {"status", "scope", "granted_at", "revoked_at", "is_active"}}]}`.
- **`POST /api/v1/parent/consents/{id}`** (`api.parent.children.view`) → **Body**: `scope` (`nullable|in:all,fingerprint,face`). **200**: `{"success": true, "message", "consent": {"status": "granted", "scope", "granted_at"}}`.
- **`DELETE /api/v1/parent/consents/{id}`** (`api.parent.children.view`) → **Body**: `reason` (optional string). **200**: `{"success": true, "message", "consent": {"status": "revoked", "revoked_at"}}` (also revokes active biometric `identifiers` & writes `audit_logs`).
- **`GET /api/v1/parent/children/{id}/cards`** (`api.parent.cards.view`) → **200**: `{"child_id", "child_name", "has_card", "current_status", "cards": [{"id", "card_number", "status", "assigned_at", "status_changed_at", "status_reason"}]}`. **404** if child not linked.
- **`POST /api/v1/parent/children/{id}/cards/report-lost`** (`api.parent.cards.report`) → **Body**: `client_request_id` (`required|string|max:100`), `reason` (`nullable|string|max:255`). **201 / 200 (replay)**: `{"status": "success", "message", "report": {"id", "client_request_id", "status": "open", "reported_at"}, "next_steps"}`. Suspends active card via `CardService::suspend()`.
- **`POST /api/v1/parent/children/{id}/cards/reinstate`** → Always **403** `{"code": "forbidden", "message": "..."}`.

### H. Staff Self-Attendance (`ParentApiController@staffAttendance`)

- **`GET /api/v1/staff/attendance`** (`permission:api.staff.self.view`) → **200**: `{"person": {"id", "name", "identifier_number", "type"}, "today": {...}|null, "history": [...]}` (up to 30 `AttendanceDay` rows). **403** if no linked `teacher`/`staff` `Person`.

### I. Teacher Timetable & Roll Call (`TeacherSessionApiController`)

- **`GET /api/v1/teacher/sessions`** (`permission:api.teacher.rollcall.view`) → **Query**: `date` (`YYYY-MM-DD`, default today). **200**: `{"teacher": {"id", "name"}, "date", "sessions": [{"id", "class_group", "subject", "day_of_week", "start_time", "end_time", "room"}]}`.
- **`GET /api/v1/teacher/sessions/{id}/roster`** (`permission:api.teacher.rollcall.view`) → **Query**: `date` (default today). **200**: `{"session": {"id", "class_name", "subject_name", "start_time", "end_time", "room"}, "date", "roster": [{"person_id", "name", "identifier_number", "status", "source", "remarks"}]}`. **404** if session missing.
- **`POST /api/v1/teacher/sessions/{id}/roll-call`** (`permission:api.teacher.rollcall.record`) → **Body**: `date` (`required|date`), `records` (`required|array`), `records.*.person_id` (`required|integer`), `records.*.status` (`required|in:present,late,sick,excused,absent`), `records.*.remarks` (`nullable|string|max:255`). **200**: `{"success": true, "updated_count": int}`.

---

## 4. Companion Mobile App Consumption Notes

- **Actively called (16 endpoints)**: `POST /auth/login`, `PUT /me/preferences`, `GET /staff/attendance`, plus 13 `/parent/*` endpoints (`children`, `children/{id}/today`, `children/{id}/attendance`, `updates`, `leave-requests` GET/POST, `announcements`, `announcements/{id}/read`, `consents` GET/POST/DELETE, `children/{id}/cards`, `children/{id}/cards/report-lost`).
- **Defined in `SchoolApiClient.php` but never called**: `getMe()` (`GET /me`), `registerDevice()` (`POST /parent/devices`), `unregisterDevice()` (calls `DELETE /parent/devices/{token}`, which **mismatches** backend `DELETE /parent/devices` expecting `token` in body).
