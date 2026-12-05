# Integrations & Async Infrastructure (`school-epresence`)

Covers push notifications, background jobs, scheduled commands, realtime broadcasting, OTP/mail, file storage, and third-party services affecting the companion mobile app (`../school-epresence-mobile`) and scanner devices.

---

## 1. Push Notifications (FCM)

- **Binding**: `AppServiceProvider` binds `PushNotificationService` → `App\Domain\Notification\Services\FcmPushNotificationService`.
- **Delivery (`FcmPushNotificationService`)**:
  - Checks `PushToken::is_active` and reads `config('services.fcm.key')`.
  - When key is configured: POSTs to legacy FCM endpoint `https://fcm.googleapis.com/fcm/send` with `Authorization: key=<fcm_key>`. Automatically deactivates (`is_active = false`) tokens returning `NotRegistered`, `InvalidRegistration`, or `MismatchSenderId`.
  - When key is missing: logs payload via `Log::info()` and sets `fcm_message_id = 'mock_fcm_...'`.
  - Always writes a `NotificationLog` row (`sent` | `failed`) and updates `push_tokens.last_used_at` on success.
- **Triggers**:
  1. **Gate Attendance (`SendAttendancePushNotificationListener`)**: Listens to `AttendanceRecorded` (queued); for `personType === 'student'`, dispatches `SendPushNotificationJob` to each active `PushToken` of linked guardians. Respects `school.settings['tone']` (`santai` | `resmi`), `arrival_emojis_enabled`, `person.short_name`, and `guardian.preferred_address`.
  2. **Card Status Changes (`CardService`)**: Dispatches `SendPushNotificationJob` when a card is `replaced`, `blocked`, or `reinstated` (if `school.settings['notify_guardian_card_status']` is enabled).
  3. **Announcements (`SendAnnouncementJob`)**: Chunks active `PushToken`s (500 per batch) for target guardians.
- **Known Gaps / UNCLEAR**:
  - **Config gap**: `config/services.php` has **no `fcm` key**, while `.env.example` defines `FIREBASE_CREDENTIALS` and `VITE_FIREBASE_VAPID_KEY` (neither is read by PHP). Unless `services.fcm.key` is injected, FCM falls back to mock logging.
  - **Mobile wiring gap**: `../school-epresence-mobile` defines `SchoolApiClient::registerDevice()` (`POST /api/v1/parent/devices`), but never calls it from any controller/view.
  - **UNCLEAR**: Whether production uses an unmerged `services.fcm.key` config or plans to migrate from legacy FCM (`fcm.googleapis.com/fcm/send`) to HTTP v1 (`FIREBASE_CREDENTIALS`).

---

## 2. Announcements (`SendAnnouncementJob`)

- **Class**: `App\Domain\Communication\Jobs\SendAnnouncementJob` (`ShouldQueue`).
- **Behavior**: Dispatched from `AnnouncementResource` `sendNow` action. Transitions `status` → `'sending'`, resolves `Guardian`s (`all`, `grade`, `class`), sends via `PushNotificationService::send()` in chunks of 500 to `Guardian` + linked `User` `PushToken`s, and updates `status = 'sent'`, `published_at`, `total_recipients`, `sent_count`, `failed_count`.
- **Code Bug**: `SendAnnouncementJob` (lines 38 & 44) queries `$query->whereHas('students', ...)` for `grade` and `class` targets, but `Guardian` defines `persons()`, not `students()`. Targeting by `grade` or `class` will throw `BadMethodCallException`.

---

## 3. Queues & Background Jobs

- **Driver (`config/queue.php`)**: Default `QUEUE_CONNECTION=database` (`jobs`, `job_batches`, `failed_jobs` with `database-uuids`, `retry_after = 90`, `after_commit = false`).
- **Tenant Middleware**: `App\Domain\Shared\Middleware\SetCurrentSchoolJobMiddleware` restores `CurrentSchool` from `$job->schoolId` (currently attached only to `SendPushNotificationJob`).

| Job Class | Queue Config | Purpose |
|---|---|---|
| `App\Domain\Notification\Jobs\SendPushNotificationJob` | `$tries = 3`, `$backoff = 10`, `SetCurrentSchoolJobMiddleware` | Sends single FCM notification to a `PushToken` and logs `NotificationLog`. |
| `App\Domain\Communication\Jobs\SendAnnouncementJob` | Default; uses `withoutGlobalScopes()` | Fans out `Announcement` push notifications in 500-token chunks. |
| `App\Jobs\AutoRetireGraduatedCardsJob` | Default; optional `?int $schoolId` | Retires active cards of `inactive`/`graduated`/`transferred`/`resigned` persons past `school.settings['card_retire_grace_days']` via `CardService::retire(..., CardChannel::System)`. |
| `App\Jobs\SeedRolesForExistingSchoolsJob` | Default | Runs `RoleCatalogueSeeder`. |

---

## 4. Scheduled & Console Commands

### Scheduled (`routes/console.php`)
- `Schedule::command('attendance:absent-cutoff')->dailyAt('11:00')->withoutOverlapping()->onOneServer();`

### Artisan Commands (`app/Console/Commands/`)

| Command | Signature | Purpose |
|---|---|---|
| `AbsentCutoffCommand` | `attendance:absent-cutoff {--school=} {--date=}` | Marks active students without an `AttendanceDay` as `sick`/`excused` (if approved `LeaveRequest` covers date) or `absent`; skips holidays/weekends unless overridden in `calendar_days`. |
| `AutoRetireCardsCommand` | `cards:auto-retire {--school=}` | Synchronously runs `AutoRetireGraduatedCardsJob::handle()`. *(Not scheduled in `routes/console.php`.)* |
| `ProvisionSchoolCommand` | `school:provision {code} {name} {--admin-email=} {--admin-name=} {--admin-password=} {--timezone=Asia/Jakarta} {--academic-year=2026/2027}` | Creates `School` (32-hex `rfid_pepper` + default settings), initial `school_admin` `User`, active `AcademicYear`, Mon–Fri `Schedule`s, runs `permissions:sync`, and seeds roles. |
| `ExportSchoolDataCommand` | `school:export {school_id} {--output=}` | Exports school academic, roster (strips `template_data`), devices (strips `token_hash`), attendance, and announcements to JSON (`storage/app/exports/export_school_{CODE}_{timestamp}.json`). |
| `SyncPermissionsCommand` | `permissions:sync {--dry-run}` | Runs `shield:generate --panel=admin --all --option=policies_and_permissions --ignore-existing-policies`, creates missing `ApiPermission` rows, reports orphans. |
| `MigrateRolesCommand` | `roles:migrate {--dry-run} {--apply}` | Migrates legacy `users.role` values to Spatie team-scoped roles (`super_admin`/`foundation` → `school_id = null`). |

---

## 5. Realtime / Broadcasting / Laravel Reverb

- **Config**: `config/broadcasting.php` (default `env('BROADCAST_CONNECTION', 'null')`; `.env.example` sets `reverb`), `config/reverb.php` (`0.0.0.0:8080`, `allowed_origins: ['*']`), `routes/channels.php`.
- **Private Channels (`routes/channels.php`)**:
  - `App.Models.User.{id}` — matching user
  - `school.{schoolId}` & `admin.school.{schoolId}` — `super_admin`, global `school_admin`, or same-school `school_admin`/`teacher`
  - `class.{classGroupId}` — `super_admin`, same-school `school_admin`, or assigned `homeroom_teacher`
  - `guardian.{guardianId}` — `super_admin` or matching `Guardian`
  - `device.{deviceId}` — `school_admin` or `operator`
- **Broadcast Events (`ShouldBroadcast`)**:
  - `AttendanceRecorded` — broadcasts on `private-school.{schoolId}`, `private-class.{classGroupId}`, `private-guardian.{guardianId}` (actively dispatched by `EventIngestService::ingest()`).
  - `DeviceStatusChanged` — defined on `private-school.{schoolId}` (not currently dispatched).
  - `SnapshotInvalidated` — defined on `private-school.{schoolId}` (not currently dispatched).
- **Frontend Usage**: `laravel-echo` and `pusher-js` are installed and `HandleScanInertiaRequests` shares `reverb` config to `/scan`, but **no frontend JS/TS file instantiates Echo**. Kiosk sync polls every 8 seconds via `ScannerSyncService` + Dexie/IndexedDB.

---

## 6. OTP & Mail Providers

- **OTP (`OtpService`, `LogOtpProvider`)**:
  - `OtpService` generates 6-digit codes cached under `otp:code:{purpose}:{sha1(identifier)}` (300s TTL, max 3 attempts, `hash_equals`).
  - `AppServiceProvider` binds `OtpProvider` → `LogOtpProvider` (writes to application log only).
  - **No SMS or WhatsApp gateway** is implemented.
- **Mail (`config/mail.php`)**: Default `MAIL_MAILER=log`; no `app/Mail/` Mailable classes exist.

---

## 7. Storage, Uploads & Exports

- **Disks (`config/filesystems.php`)**: `local` (`storage/app/private`), `public` (`storage/app/public` → `/storage`), `s3` (env-configured).
- **Upload Locations**:
  - Leave attachments (`ParentApiController::storeLeaveRequest`): `public` disk → `leave_attachments/` (`jpg,jpeg,png,pdf`, max 4 MB).
  - Student / Teacher photos (`StudentForm`, `TeacherForm`): default disk → `students/photos/`, `teachers/photos/` (max 2 MB; served via `/storage/...`).
  - Biometric consent evidence (`BiometricConsentResource`): default disk → `biometric-consents/`.
  - Login appearance assets (`LoginThemeOptions`): `logo_path`, `logo_dark_path`, `background_image_path` (public disk).
  - Temp CSV imports (`CardImport`, `ManageTimetableSessions`): `local` disk → `temp-card-imports/`, `temp-timetable-imports/` (deleted immediately after processing).
- **Exports**: Streamed UTF-8 CSV (`fputcsv`, `id`/`en`) from `AttendanceReport`, `StudentAttendanceReport`, `StaffAttendanceReport`, `CardsReport`, `CardImport` template, `ManageTimetableSessions` template; JSON school export via `school:export`.

---

## 8. Webhooks & Third-Party Services

- **Webhooks**: None (no inbound or outbound webhook endpoints/handlers).
- **Key `.env` Variables**: `RFID_PEPPER` (fallback when `schools.rfid_pepper` unset), `REVERB_*` / `VITE_REVERB_*`, `FIREBASE_CREDENTIALS` / `VITE_FIREBASE_VAPID_KEY`, `API_PERMISSION_LOG_ONLY`.
- **Unused Config Stubs**: `config/services.php` contains standard Laravel stubs (`postmark`, `resend`, `ses`, `slack`) — none are called in domain code.
