# Features & Filament Admin Panel (`school-epresence`)

Panel: `App\Providers\Filament\AdminPanelProvider` (`id: admin`, `path: /admin`).
Related mobile app: [`../school-epresence-mobile`](../school-epresence-mobile) (*SchoolAbsen Parent*).

---

## 1. Navigation Tree

- **Dashboard** (`App\Filament\Pages\Dashboard`, `/admin`) — Role-compliant 12-column responsive dashboard powered by `DashboardMetricsService` and 9 widgets in `app/Filament/Widgets/`: `DashboardWelcomeWidget` (greeting, role/context pills, `super_admin` school switcher, permission-gated quick actions), `SchoolStatsOverviewWidget` (`super_admin`/`foundation`/`school_admin`/`staff`), `TeacherStatsOverviewWidget` (`homeroom_teacher` class-scoped), `AttendanceTrendChartWidget` (7/14/30d line chart), `TodayAttendanceBreakdownChartWidget` (doughnut chart), `MultiSchoolOverviewTableWidget` (`super_admin` & `foundation`), `RecentGateActivityTableWidget` (`super_admin`/`school_admin`/`staff`), `OperationalAlertsWidget` (`super_admin`/`foundation`/`school_admin`/`staff`), `TeacherTodaySessionsWidget` & `TeacherClassAttendanceWatchlistWidget` (`homeroom_teacher`).
- **Students & Roster** (`admin.navigation_groups.roster`)
  - `StudentResource` (`/admin/students`, sort 1)
  - `TeacherResource` (`/admin/teachers`, sort 2)
  - `GuardianResource` (`/admin/guardians`, sort 3)
  - `RapidEnrolment` (`/admin/rapid-enrolment`, sort 3)
  - `BiometricConsentResource` (`/admin/biometric-consents`, sort 4)
  - `UnassignedCardsQueue` (`/admin/unassigned-cards-queue`, sort 4)
  - `CardBatchResource` (`/admin/card-batches`, sort 5)
  - `CardReportResource` (`/admin/card-reports`, sort 6)
  - `CardImport` (`/admin/card-import`, sort 6)
  - `CardOwnerLookup` (`/admin/card-owner-lookup`, sort 7)
  - `CardsReport` (`/admin/cards-report`, sort 8)
- **Academic Data** (`admin.navigation_groups.academic`)
  - `AcademicYearResource` (`/admin/academic-years`, sort 1)
  - `GradeResource` (`/admin/grades`, sort 2)
  - `ClassGroupResource` (`/admin/class-groups`, sort 3)
  - `SubjectResource` (`/admin/subjects`, sort 4)
  - `TimetableSessionResource` (`/admin/timetable-sessions`, sort 5; sub-page `/years/{record}`)
- **Attendance & Schedules** (`admin.navigation_groups.attendance`)
  - `AnomalyResource` (`/admin/anomalies`, sort 4)
  - `StudentAttendanceReport` (`/admin/student-attendance-report`, sort 6)
  - `StaffAttendanceReport` (`/admin/staff-attendance-report`, sort 7)
  - *(Hidden from nav)* `AttendanceReport` (`/admin/attendance-report`)
- **Access Control Management** (`admin.navigation_groups.access_control`)
  - `UserResource` (`/admin/users`, sort 1)
  - `RoleResource` (`/admin/shield/roles`)
- **Settings** (`admin.navigation_groups.settings`)
  - `SchoolSettings` (`/admin/school-settings`)
  - `ScannerTheme` (`/admin/scanner-theme`, sort 2)
  - `ClassroomScannerTheme` (`/admin/classroom-scanner-theme`, sort 3)
  - `IndexLoginAppearance` (`/admin/index-login-appearance`, sort 3)
  - *(Hidden alias)* `LoginAppearance` (`/admin/login-appearance` → redirects to `index-login-appearance`)
- **System & Multi-School** *(dynamic group `admin.navigation_groups.platform`)*
  - `SchoolResource` (`/admin/schools`, sort 1)
- **School Announcements** *(dynamic group `admin.resources.announcements`)*
  - `AnnouncementResource` (`/admin/announcements`, sort 1)
- **Auth Page**: `App\Filament\Pages\Auth\Login` (`/admin/login`)

---

## 2. Students & Roster

### `StudentResource`
- **Purpose**: Manage student roster records, class assignments, photos, and RFID card lifecycle.
- **Class / Files**: `app/Filament/Resources/Students/StudentResource.php` (`Pages/{List,Create,Edit}Student`, `Schemas/StudentForm.php`, `Tables/StudentsTable.php`).
- **Form Fields**: `identifier_number` (unique/`school_id`), `name`, `nickname`, `gender` (`male|female`), `class_group_id`, `status` (`active|inactive|graduated|transferred`), `photo_path` (`students/photos`), `phone`, `email`.
- **Table Columns**: `photo_path`, `identifier_number`, `name`, `activeCard.card_number`, `activeCard.status`, `gender`, `classGroup.name`, `status`.
- **Filters**: `class_group_id`, `card_status` (`has_active|no_card|suspended|blocked`), `status`, `gender`.
- **Actions / Bulk Actions**: `EditAction`; Bulk: `bulk_block_cards` (`identifier.block` → `CardService::block()`), `bulk_retire_cards` (`identifier.retire` → `CardService::retire()`), `DeleteBulkAction` (guarded by `PreventsDeletionWithRelations`).
- **Relation Managers / Widgets**: `App\Filament\RelationManagers\CardsRelationManager` (`assign`, `replace`, `suspend`, `reinstate`, `block`, `retire` via `CardService`). No widgets.
- **Permissions / Scope**: `App\Policies\PersonPolicy` (`viewAny/view`: `isSchoolAdmin() || isTeacher()`; `create/update/delete`: `isSchoolAdmin()`). `getEloquentQuery()` filters `type = 'student'` + `DataScope::scopeStudents()`.
- **Related Models / Jobs / Events**: `Person`, `ClassGroup`, `Identifier`, `IdentifierStatusHistory`, `SyncChange`, `AuditLog`, `SendPushNotificationJob`.
- **API / Mobile Impact**: Appears in `GET /parent/children`, `/scanner/bootstrap`, `/scanner/registration/candidates`. Card block/retire/replace updates `GET /parent/children/{id}/cards` and queues guardian push notifications.
- **Status**: Done.

### `TeacherResource`
- **Purpose**: Manage teachers & administrative staff, auto-provision or link `User` accounts/roles, and manage their RFID cards.
- **Class / Files**: `app/Filament/Resources/Teachers/TeacherResource.php` (`Pages/{List,Create,Edit}Teacher`, `Schemas/TeacherForm.php`, `Tables/TeachersTable.php`).
- **Form Fields**: `identifier_number`, `name`, `nickname`, `type` (`teacher|staff`), `gender`, `status` (`active|inactive`), `photo_path` (`teachers/photos`), `phone`, `email`, `create_user_account` toggle, `user_id`, `user_role`, `user_password` (default `'password123'`).
- **Table Columns**: `photo_path`, `identifier_number`, `name`, `activeCard.card_number`, `activeCard.status`, `type`, `gender`, `phone`, `user.email`, `user.role`, `status`.
- **Filters**: `type`, `card_status`, `status`.
- **Actions / Bulk Actions**: `EditAction`, `createUser` modal; Bulk: `bulk_block_cards`, `bulk_retire_cards`, `DeleteBulkAction`.
- **Relation Managers / Widgets**: `CardsRelationManager`. No widgets.
- **Permissions / Scope**: `App\Policies\PersonPolicy`; `getEloquentQuery()` filters `type IN ('teacher', 'staff')`. *(Note: `user_role` lacks server-side `PrivilegeEscalationGuard` check.)*
- **Related Models / Jobs**: `Person`, `User`, Spatie `Role`, `Identifier`, `CardService`, `SendPushNotificationJob`.
- **API / Mobile Impact**: Linked `User` enables `GET /staff/attendance` in mobile app and `GET /teacher/sessions*` / `/scan/{code}` access.
- **Status**: Done.

### `GuardianResource`
- **Purpose**: Manage parent/guardian records and attach linked students.
- **Class / Files**: `app/Filament/Resources/Guardians/GuardianResource.php` (`Pages/{List,Create,Edit}Guardian`, `Schemas/GuardianForm.php`, `Tables/GuardiansTable.php`, `RelationManagers/PersonsRelationManager.php`).
- **Form Fields**: `name`, `relationship` (`father|mother|guardian`), `address_preference` (`Ayah|Bunda|Bapak|Ibu|Ayah/Bunda`), `phone`, `email`, `address`.
- **Table Columns / Filters**: `name`, `relationship`, `phone`, `email`, `persons_count`; Filter: `relationship`.
- **Relation Managers**: `PersonsRelationManager` (`AttachAction` with `is_primary` toggle, `DetachAction`, `DetachBulkAction` — *note: attach dropdown does not filter `type = 'student'`*).
- **Permissions**: `App\Policies\GuardianPolicy` (`viewAny/view`: `isSchoolAdmin() || isTeacher()`; `create/update/delete`: `isSchoolAdmin()`).
- **API / Mobile Impact**: Determines which children a mobile user sees across all `/api/v1/parent/*` endpoints and who receives attendance/card push notifications.
- **Status**: Done.

### `RapidEnrolment`
- **Purpose**: High-speed sequential USB-RFID card assignment queue for active students (by class) or staff lacking an active card.
- **Class / File**: `app/Filament/Pages/RapidEnrolment.php` (View: `resources/views/filament/pages/rapid-enrolment.blade.php`).
- **Controls / Actions**: `targetType` (`student|staff`), `selectedClassGroupId`, masked `scanInput` → `assignCurrent()` calling `CardService::assign(..., CardChannel::Rapid)`.
- **Permissions**: `HasPageShield` (`View:RapidEnrolment`); checks `identifier.lookup_owner` before revealing duplicate card owner name. *(Does not separately check `identifier.rapid_enrol`.)*
- **API / Mobile Impact**: Writes `Identifier`, `SyncChange` (`/scanner/sync`), and enables parent card visibility (`/parent/children/{id}/cards`).
- **Status**: Done.

### `BiometricConsentResource`
- **Purpose**: Record, inspect, and revoke student/staff biometric consent (purging biometric templates on revocation).
- **Class / File**: `app/Filament/Resources/BiometricConsents/BiometricConsentResource.php` (`Pages/ManageBiometricConsents.php`).
- **Form Fields**: `person_id`, `guardian_id`, `scope` (`all|fingerprint|face`), `status` (`granted|revoked`), `evidence_path` (`biometric-consents`), `revoked_reason`.
- **Table Columns / Filters / Actions**: `person.name`, `person.type`, `guardian.name`, `scope`, `status`, `evidence_path` icon, `granted_at`, `revoked_at`; Filters: `status`, `scope`; Row actions: `revoke` (calls `BiometricConsentService::revokeConsent()`, purges `fingerprint`/`face` `Identifier`s, writes `AuditLog`), `EditAction`, `DeleteAction`.
- **Permissions**: `App\Domain\Biometrics\Policies\BiometricConsentPolicy` (`isSuperAdmin() || isSchoolAdmin() || can('*:BiometricConsent')`).
- **API / Mobile Impact**: Syncs with `GET /parent/consents`, `POST /parent/consents/{id}`, `DELETE /parent/consents/{id}` in the mobile app.
- **Status**: Done *(Note: manual `EditAction` to `revoked` bypasses `BiometricConsentService::revokeConsent()`)*.

### `UnassignedCardsQueue`
- **Purpose**: Triage unknown/unassigned RFID UIDs rejected at scanners (`AttendanceEvent` where `reject_reason` in `['unrecognized_credential', 'card_unassigned']`).
- **Class / File**: `app/Filament/Pages/UnassignedCardsQueue.php`.
- **Table Columns / Actions**: `credential_hash`, `scan_count`, `first_seen_at`, `last_seen_at`, `device_id`; Row actions: `assign` (select `person_id` + `card_number`, replaces existing active card, marks events ignored, writes `SyncChange`), `ignore`.
- **Permissions**: `HasPageShield` (`View:UnassignedCardsQueue`).
- **API / Mobile Impact**: Newly assigned cards sync to scanners via `/scanner/sync` and appear in `/parent/children/{id}/cards`.
- **Status**: Done *(bypasses `CardService` so omits `AuditLogger` & push notification)*.

### `CardBatchResource`
- **Purpose**: Track blank RFID card stock batches and intake raw UIDs as `unassigned` `Identifier` stock.
- **Class / File**: `app/Filament/Resources/CardBatches/CardBatchResource.php` (`Pages/ListCardBatches.php`).
- **Table Columns / Header Actions**: `name`, `quantity`, `received_at`, `creator.name`, `created_at`; Header action: `intake_batch` (visible if `identifier.assign`, calls `CardService::intakeBatch()`).
- **Permissions**: `App\Domain\Card\Policies\CardBatchPolicy` (Shield permissions `*:CardBatch`).
- **API / Mobile Impact**: Populates `unassigned` stock used by `CardService::assign()` (admin & `/scanner/registration/assign`).
- **Status**: Done.

### `CardReportResource`
- **Purpose**: Triage and resolve guardian lost-card reports, optionally reinstating suspended cards.
- **Class / File**: `app/Filament/Resources/CardReports/CardReportResource.php` (`Pages/ListCardReports.php`).
- **Table Columns / Filters / Actions**: `created_at`, `identifier.person.name`, `identifier.card_number`, `guardian.name`, `reason`, `status` (`open|resolved`), `resolver.name`, `resolved_at`; Filter: `status`; Row actions: `reinstate` (checks `identifier.reinstate`, calls `CardService::reinstate()`), `resolve`.
- **Permissions**: `App\Domain\Card\Policies\CardReportPolicy` (Shield permissions `*:CardReport`).
- **API / Mobile Impact**: Receives reports from `POST /parent/children/{id}/cards/report-lost`; reinstating sends `SendPushNotificationJob` (if enabled) and updates `/parent/children/{id}/cards` + `/scanner/sync`.
- **Status**: Done.

### `CardImport`
- **Purpose**: Bulk CSV import mapping `identifier_number` + `raw_uid` + `card_number` to `Person` records, deleting the CSV immediately after processing.
- **Class / File**: `app/Filament/Pages/CardImport.php`.
- **Controls / Actions**: `download_template` CSV, `file` upload (`local` disk `temp-card-imports`), `processImport(CardService)`.
- **Permissions**: `HasPageShield` (`View:CardImport`).
- **Status**: **Partial / Broken** — `CardImport.php` calls `$cardService->assign()` with invalid named arguments (`actorUserId:`, `schoolId:`), causing every row to fail with a caught `Error`.

### `CardOwnerLookup`
- **Purpose**: Rate-limited (20/min/user) physical RFID card lookup tool with masked owner display and `AuditLogger` trail.
- **Class / File**: `app/Filament/Pages/CardOwnerLookup.php`.
- **Controls / Actions**: `scan_input` → `lookup(HashRfidUidService, AuditLogger)`.
- **Permissions**: `HasPageShield` (`View:CardOwnerLookup`).
- **Status**: Done.

### `CardsReport`
- **Purpose**: 5-tab RFID card lifecycle & anomaly reporting with localized CSV export.
- **Class / File**: `app/Filament/Pages/CardsReport.php`.
- **Tabs / Filters**: `no_cards` (`noCardsRole`), `issued_period` (`issuedFrom`, `issuedTo`), `replacements` (`minReplacements`), `unknown_scans`, `blocked_attempts`; `exportLocale` (`id|en`); `exportCsv()`.
- **Permissions**: `HasPageShield` (`View:CardsReport`).
- **Status**: Done *(Minor bug: `exportCsv()` for `no_cards` ignores `$this->noCardsRole` filter)*.

---

## 3. Academic Data

### `AcademicYearResource`
- **Purpose**: Manage academic years and child semesters.
- **Class / Files**: `app/Filament/Resources/AcademicYears/AcademicYearResource.php` (`Pages/{List,Create,Edit}AcademicYear`, `Schemas/AcademicYearForm.php`, `Tables/AcademicYearsTable.php`, `RelationManagers/SemestersRelationManager.php`).
- **Form / Table**: `name`, `is_active` (overlap-validated), `start_date`, `end_date`; Table: `name`, `start_date`, `end_date`, `is_active`, `semesters_count`; Bulk: `DeleteBulkAction`.
- **Relation Manager**: `SemestersRelationManager` (`order`, `name`, `start_date`, `end_date`, `is_active`).
- **Permissions**: `App\Policies\AcademicYearPolicy`.
- **Status**: Done.

### `GradeResource`
- **Purpose**: Manage grade levels (`level`, `name`) with class group counts.
- **Class / File**: `app/Filament/Resources/Grades/GradeResource.php` (`Pages/ManageGrades.php`).
- **Form / Table**: `name`, `level` (1–20, unique/`school_id`); Table: `level`, `name`, `class_groups_count`; Actions: `EditAction`, `DeleteAction`, `DeleteBulkAction`.
- **Permissions**: `App\Policies\GradePolicy`.
- **API / Mobile Impact**: Used by `Announcement` grade targeting (`GET /parent/announcements`).
- **Status**: Done.

### `ClassGroupResource`
- **Purpose**: Manage class groups (`rombongan belajar`) linked to grade, academic year, and homeroom teacher.
- **Class / Files**: `app/Filament/Resources/ClassGroups/ClassGroupResource.php` (`Pages/{List,Create,Edit}ClassGroup`, `Schemas/ClassGroupForm.php`, `Tables/ClassGroupsTable.php`).
- **Form / Table**: `name`, `grade_id`, `academic_year_id`, `homeroom_teacher_id` (unique per year); Table: `name`, `grade.name`, `academicYear.name`, `homeroomTeacher.name`, `students_count`; Filters: `grade_id`, `academic_year_id`.
- **Permissions / Scope**: `App\Policies\ClassGroupPolicy`; `DataScope::scopeClassGroups()`.
- **API / Mobile Impact**: Exposed in `/parent/children`, `/parent/consents`, `/scanner/bootstrap`, `/teacher/sessions`.
- **Status**: Done.

### `SubjectResource`
- **Purpose**: Manage subjects, unique classroom scan codes (`/scan/{unique_code}`), and default teachers.
- **Class / File**: `app/Filament/Resources/Subjects/SubjectResource.php` (`Pages/ManageSubjects.php`).
- **Form / Table / Actions**: `code`, `unique_code`, `name`, `default_teacher_id`, `is_active`; Row action: `open_scan` (`/scan/{unique_code}`), `EditAction`, `DeleteAction`.
- **Permissions**: `App\Domain\Academic\Policies\SubjectPolicy`.
- **API / Mobile Impact**: Exposed in `/teacher/sessions*`; powers web `/scan/{code}` classroom scanner.
- **Status**: Done.

### `TimetableSessionResource`
- **Purpose**: Manage weekly class timetable sessions, bulk spreadsheet/matrix editor, CSV import, cross-year schedule copy, manual roll-call, and gate-to-session attendance derivation.
- **Class / Files**: `app/Filament/Resources/TimetableSessions/TimetableSessionResource.php`, `Pages/ManageTimetableSessions.php`, `Pages/ManageAcademicYearTimetable.php` (`/years/{record}`), `Components/AcademicYearScheduleGroupsTable.php`.
- **Form / Table / Actions**: `academic_year_id`, `class_group_id`, `subject_id`, `teacher_id`, `day_of_week` (1–7), `start_time`, `end_time`, `room`, `is_active`; Row actions: `open_scan`, `mark_student` (`SessionAttendanceService::recordTeacherRollCall`), `sync_gate` (`SessionAttendanceService::deriveForDate`), `EditAction`, `DeleteAction`; Bulk: `copy_to_academic_year` (`TimetableCopyService`), `DeleteBulkAction`; Header: `open_year_spreadsheet`, `copy_year_schedule`, `import_timetable`, `download_template`, `derive_all_gate`.
- **Permissions / Scope**: `App\Domain\Academic\Policies\TimetableSessionPolicy`; `DataScope::scopeTimetableSessions()`.
- **API / Mobile Impact**: Drives `GET /teacher/sessions`, `GET /teacher/sessions/{id}/roster`, `POST /teacher/sessions/{id}/roll-call`, and web `/scan/{code}`.
- **Status**: Done.

---

## 4. Attendance & Schedules

### `AnomalyResource`
- **Purpose**: Review, resolve, or dismiss attendance anomalies (`clock_drift`, `unknown_credential`, `impossible_travel`, `rapid_duplicate`).
- **Class / File**: `app/Filament/Resources/Anomalies/AnomalyResource.php` (`Pages/ManageAnomalies.php`).
- **Table / Filters / Actions**: `created_at`, `type`, `severity`, `device.name`, `person.name`, `status`; Filters: `status`, `severity`; Row actions: `resolve` (modal `resolution_notes`), `dismiss`.
- **Permissions**: `App\Domain\Attendance\Policies\AnomalyPolicy`.
- **Status**: **Partial** — `ManageAnomalies` exposes `CreateAction`, but `AnomalyResource::form()` returns `[]` (empty form).

### `StudentAttendanceReport`
- **Purpose**: Student attendance summary, daily log, per-class recap, absent list, and localized CSV export.
- **Class / File**: `app/Filament/Pages/StudentAttendanceReport.php`.
- **Controls**: Tabs `summary|daily_log|class_recap|subject_attendance|absent_list`; Filters: `filterClassGroupId`, `filterSubjectId`, `filterDateFrom`, `filterDateTo`, `filterStatus`, `exportLocale`; `exportCsv()`.
- **Permissions**: `HasPageShield` (`View:StudentAttendanceReport`).
- **Status**: Done *(Note: `daily_logs` & `absent_list` cap at 200 rows, affecting CSV export)*.

### `StaffAttendanceReport`
- **Purpose**: Teacher & staff attendance summary, daily log, absent list, and localized CSV export.
- **Class / File**: `app/Filament/Pages/StaffAttendanceReport.php`.
- **Controls**: Tabs `summary|daily_log|absent_list`; Filters: `filterRole` (`all_staff|teacher|staff`), `filterDateFrom`, `filterDateTo`, `filterStatus`, `exportLocale`; `exportCsv()`.
- **Permissions**: `HasPageShield` (`View:StaffAttendanceReport`).
- **Status**: Done *(same 200-row cap on `daily_logs` / `absent_list` CSV)*.

### `AttendanceReport` *(Hidden from Navigation)*
- **Purpose**: Legacy unified student/staff attendance report hub.
- **Class / File**: `app/Filament/Pages/AttendanceReport.php` (`shouldRegisterNavigation(): false`).
- **Permissions**: `HasPageShield` (`View:AttendanceReport`).
- **Status**: Superseded by `StudentAttendanceReport` & `StaffAttendanceReport`.

---

## 5. Access Control Management

### `UserResource`
- **Purpose**: Manage panel/API user accounts, role assignments, suspension/reactivation, and `Person` linking.
- **Class / Files**: `app/Filament/Resources/Users/UserResource.php` (`Pages/{List,Create,Edit}User`, `Schemas/UserForm.php`, `Tables/UsersTable.php`).
- **Form / Table / Actions**: `name`, `email`, `phone`, `locale`, `password`, `is_active`, `roles`, `person_id`; Filters: `role`, `is_active`; Row actions: `EditAction`, `suspend` (`User::suspend()` revokes Sanctum tokens & sessions), `reactivate`, `resetPassword`, `invite` *(notification stub — sends no email)*; Bulk: `DeleteBulkAction`.
- **Permissions / Guards**: `App\Policies\UserPolicy`; `PrivilegeEscalationGuard` enforced in `CreateUser`, `EditUser`, and `UsersTable::suspend`.
- **API / Mobile Impact**: `suspend()` immediately invalidates Sanctum tokens (401 on mobile API).
- **Status**: Done *(except `invite` action is a notification-only stub)*.

### `RoleResource`
- **Purpose**: Manage Spatie team-scoped roles, hierarchy `order`, and Shield permission matrix.
- **Class / Files**: `app/Filament/Resources/Roles/RoleResource.php` (`Pages/{List,Create,View,Edit}Role`, slug `shield/roles`).
- **Form / Table / Actions**: `name`, `order`, `guard_name`, Shield permission tabs; Reorderable by `order`; Actions: `ViewAction`, `EditAction` (`resetToDefault` on `is_system` roles via `RoleCatalogueSeeder`), `DeleteAction` (hidden on `is_system` / higher-order roles).
- **Permissions / Guards**: `App\Policies\RolePolicy`; `PrivilegeEscalationGuard::ensureCannotGrantUnheldPermissions()`.
- **API / Mobile Impact**: Controls `ApiPermission` grants (`api.parent.*`, `api.staff.self.view`, `api.teacher.*`, `api.operator.*`).
- **Status**: Done *(minor quirk: table `authorizeReorder` checks `'reorder_role'` instead of `'Reorder:Role'`)*.

---

## 6. Settings & Platform

### `SchoolSettings`
- **Purpose**: Configure school identity (`name`, `timezone`, `locale`), 7-day school-wide `Schedule` rows, scanner/late/debounce/drift/retire rules, RFID `reader_profile` (with live UID test-scan), and notification `tone`/alerts.
- **Class / File**: `app/Filament/Pages/SchoolSettings.php`.
- **Permissions**: `HasPageShield` (`View:SchoolSettings`).
- **API / Mobile Impact**: Governs `late_minutes`, push notification wording (`tone`, `arrival_emojis_enabled`, `notify_guardian_card_status`), and `/scanner/bootstrap` config.
- **Status**: Done.

### `ScannerTheme` & `ClassroomScannerTheme`
- **Purpose**: Preview and select visual themes (`playful`, `modern_dark`, `retro`) for Gate Kiosk (`/scan`) and Classroom Scanner (`/scan/{code}`).
- **Class / Files**: `app/Filament/Pages/ScannerTheme.php`, `app/Filament/Pages/ClassroomScannerTheme.php`.
- **Permissions**: `HasPageShield` (`View:ScannerTheme`, `View:ClassroomScannerTheme`).
- **API / Mobile Impact**: None on mobile app; updates `/scan` and `/scan/{code}` UI.
- **Status**: Done.

### `IndexLoginAppearance` & `LoginAppearance` *(Hidden Alias)* & `Auth\Login`
- **Purpose**: Platform-wide theme editor (`classic|retro|animated|modern`) with signed iframe preview for `/` and `/admin/login`.
- **Class / Files**: `app/Filament/Pages/IndexLoginAppearance.php`, `app/Filament/Pages/LoginAppearance.php` (hidden redirect alias), `app/Filament/Pages/Auth/Login.php`.
- **Permissions**: `HasPageShield` (`View:IndexLoginAppearance`, excluded from `school_admin` by default).
- **Status**: **Partial** — `LoginThemeOptions` supports `logo_path`, `logo_dark_path`, and `background_image_path`, but the UI view exposes no upload inputs for them.

### `SchoolResource`
- **Purpose**: Super-admin CRUD for tenant schools (`name`, `code`, `timezone`, `locale`, `is_active`).
- **Class / File**: `app/Filament/Resources/Schools/SchoolResource.php` (`Pages/ManageSchools.php`).
- **Permissions**: `App\Domain\Tenancy\Policies\SchoolPolicy`.
- **Status**: Done.

### `AnnouncementResource`
- **Purpose**: Create and dispatch push-notification announcements (`all`, `grade`, `class`).
- **Class / File**: `app/Filament/Resources/Announcements/AnnouncementResource.php` (`Pages/ManageAnnouncements.php`).
- **Actions**: `sendNow` dispatches `SendAnnouncementJob`.
- **Permissions**: `App\Domain\Communication\Policies\AnnouncementPolicy`.
- **API / Mobile Impact**: Delivered to mobile app `GET /parent/announcements` + FCM push.
- **Status**: **Partial / Bug** — `SendAnnouncementJob` calls `whereHas('students', ...)` instead of `persons()` when `target_type` is `grade` or `class`.

---

## 7. Non-Panel Web & Scanner Routes

| Route | Controller / Handler | Purpose |
|---|---|---|
| `GET /` (`home`) | `IndexController` | Public landing page styled by `LoginAppearanceResolver`. |
| `POST /locale`, `GET /locale/{locale}` | `LocaleController` | Switches `id`/`en` locale. |
| `GET /scan`, `/scan/manifest.json`, `/scan/sw.js` | `routes/scan.php` (Inertia/React) | Offline-first Gate Kiosk PWA (`Dexie` IndexedDB + 8s `ScannerSyncService` polling `/api/v1/scanner/*`). |
| `GET /scan/{code}`, `POST /scan/{code}/{toggle,tap,mark-manual}` | `SubjectScanController` | Authenticated teacher classroom subject scanner writing `SessionAttendance`. *(Note: `toggle`/`tap`/`mark-manual` only check `Auth::check()`, not school/role.)* |

---

## 8. `UNCLEAR:` Items (Models Without Filament Admin UI)

The following models have migrations, domain logic, and/or API endpoints, and several have Policies in `app/Policies/`, but **no Filament Resource or Page exists for them** in `app/Filament/`:
- `UNCLEAR:` `LeaveRequest` (`app/Policies/LeaveRequestPolicy.php`) — parents submit via `POST /api/v1/parent/leave-requests`, but there is no Filament admin/homeroom UI to approve or reject leave requests.
- `UNCLEAR:` `Device` (`app/Policies/DevicePolicy.php`) — kiosks pair via `POST /api/v1/scanner/pair`, but there is no Filament UI to list, revoke, or set devices to `maintenance`.
- `UNCLEAR:` `AttendanceDay` (`app/Policies/AttendanceDayPolicy.php`) & `AttendanceAdjustment` — reports are read-only; no Filament UI exists for manual daily attendance overrides.
- `UNCLEAR:` `CalendarDay` & class/grade-scoped `Schedule` (`app/Policies/SchedulePolicy.php`) — `SchoolSettings` only edits school-wide weekly `Schedule`s; no Filament UI manages `CalendarDay` holidays/exams or grade/class-specific schedules.
- `UNCLEAR:` `AuditLog` & `NotificationLog` — written by services/jobs, with no Filament viewer.
