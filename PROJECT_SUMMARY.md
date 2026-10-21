# SchoolAbsen: Project Execution Summary & Operational Runbook

| Document Metadata | Value |
|---|---|
| **Project Name** | School Attendance & Presence System (*SchoolAbsen*) |
| **Monorepo / Backend** | `/home/rizalabulfata/Documents/Developer/PHP/Laravel/school-epresence` |
| **Parent Mobile App** | `/home/rizalabulfata/Documents/Developer/PHP/Laravel/school-epresence-mobile` |
| **Total Tasks Completed** | 329 Atomic Tasks (Phase 0 → Phase 4) |
| **Test Suite Coverage** | 110 / 110 Passing Tests (99 Backend Pest tests, 11 Mobile Pest tests) |
| **Architecture** | Laravel 12 Modular Monolith + Offline-First React 19 PWA Kiosk + NativePHP Mobile 4.6 |
| **PHP Version** | PHP 8.4 with Strict Types & Constructor Promotion |

---

## Table of Contents
1. [Executive Summary & Core Architecture](#1-executive-summary--core-architecture)
2. [What Has Been Done (Phased Deliverables Breakdown)](#2-what-has-been-done-phased-deliverables-breakdown)
   - [Phase 0 — Discovery, Spikes & Feasibility](#phase-0--discovery-spikes--feasibility)
   - [Phase 1 — Pilot-Ready MVP (Sprints 1.1 - 1.5)](#phase-1--pilot-ready-mvp-sprints-11---15)
   - [Phase 2 — Operational Enhancements (Sprints 2.1 - 2.5)](#phase-2--operational-enhancements-sprints-21---25)
   - [Phase 3 — Biometric Enrolment & Multi-Driver Gate Recognition](#phase-3--biometric-enrolment--multi-driver-gate-recognition)
   - [Phase 4 — Multi-School Platform Activation](#phase-4--multi-school-platform-activation)
3. [How to Deal With It (Operational Guide & Runbook)](#3-how-to-deal-with-it-operational-guide--runbook)
   - [A. Day-to-Day Operations & CLI Tooling](#a-day-to-day-operations--cli-tooling)
   - [B. Gate Scanner Kiosk Setup & Hardware Bridge](#b-gate-scanner-kiosk-setup--hardware-bridge)
   - [C. Parent Mobile App Deployment & Sync](#c-parent-mobile-app-deployment--sync)
   - [D. Scheduled Daemons & Background Workers](#d-scheduled-daemons--background-workers)
4. [Technical Gotchas, Edge Cases & How We Solved Them](#4-technical-gotchas-edge-cases--how-we-solved-them)
5. [Troubleshooting Guide & Failure Matrix](#5-troubleshooting-guide--failure-matrix)
6. [Codebase Directory & File Reference Index](#6-codebase-directory--file-reference-index)

---

## 1. Executive Summary & Core Architecture

SchoolAbsen is an enterprise-grade, multi-tenant school attendance platform designed for Indonesian K-12 educational institutions. It provides real-time gate attendance monitoring via RFID, fingerprint, and face recognition, seamless offline sync during gate peak hours, automated WhatsApp/FCM push notifications to parents, teacher classroom roll call, and multi-school identity federation.

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│                             SchoolAbsen Architecture                             │
└──────────────────────────────────────────────────────────────────────────────────┘

   Gate Hardware               Kiosk Client (PWA)                Laravel 12 Backend
 ┌───────────────┐          ┌───────────────────────┐         ┌────────────────────────┐
 │ USB RFID /    │  Wedge   │  Inertia v3 + React19 │  HTTPS  │  API Gateway           │
 │ Fingerprint / ├─────────►│  /scan Route          ├────────►│  (Sanctum Scoped Auth) │
 │ Face Camera   │          │  Dexie (IndexedDB)    │ Batch   └──────────┬─────────────┘
 └───────▲───────┘          └───────────┬───────────┘            │       │
         │                              │ Offline Sync           │       ▼
   WS Bridge (8282)             Sync Event / Outbox              │   Domain Services
   (Local Daemon)                       │                        │   - Attendance Engine
                                        ▼                        │   - Anomaly Detection
                              IndexedDB Local Cache              │   - Consent Engine
                                                                 │   - Roll Call Service
                                                                 │
 ┌───────────────────────┐          ┌───────────────────────┐    │       ▼
 │  Parent Mobile App    │  REST    │  Multi-Tenant Database│◄───┘   Async Queue
 │  (NativePHP 4.6)      ├─────────►│  Row-Level SchoolScope│        - Reverb Broadcast
 │  Cross-School Switcher│          │  (PostgreSQL/MySQL)   │        - FCM v1 Push
 └───────────────────────┘          └───────────────────────┘        - Cutoff Schedulers
```

### Key Architectural Decisions (ADR Summary)
- **ADR-01 (Modular Monolith):** Single repository housing backend APIs, Filament 4 backoffice, and Vite-bundled React 19 scanner kiosk.
- **ADR-02 (Row-Level Multi-Tenancy):** Tenancy isolation via `school_id` foreign keys, `BelongsToSchool` model traits, and global `SchoolScope` enforcement.
- **ADR-04 (Offline Idempotency):** Scanners generate RFC 4122 UUID v4 (`client_event_id`). Server absorbs duplicates via unique `(school_id, client_event_id)` constraints.
- **ADR-05 (Salt-Pepper RFID Storage):** Raw card numbers are never stored in plaintext. They are indexed as HMAC-SHA256 hashes using a per-school pepper.
- **ADR-06 & 07 (Realtime & Push):** Laravel Reverb private WebSocket channels for live dashboard monitors; asynchronous queued workers for Firebase Cloud Messaging (FCM v1).

---

## 2. What Has Been Done (Phased Deliverables Breakdown)

### Phase 0 — Discovery, Spikes & Feasibility
- **Benchmarks & Protocol Validation:** Validated sub-200ms wedge keystroke ingest and sub-50ms IndexedDB local queries.
- **Security & Cryptography:** Implemented HMAC-SHA256 salted and peppered UID hashing (`HashRfidUidService`) preventing physical card cloning from database dumps.
- **Token Capability Partitioning:** Configured Laravel Sanctum token capabilities separating device abilities (`scanner:ingest`, `scanner:sync`) from administrative credentials.
- **Architecture Baseline:** Authored ADR-01 through ADR-12 and resolved all 11 open PRD design queries.

### Phase 1 — Pilot-Ready MVP (Sprints 1.1 - 1.5)
- **Sprint 1.1 (Foundation & Tenancy):**
  - Database schema for schools, academic years, terms, classes, students, guardians, staff, devices, and schedules.
  - Contextual singleton `CurrentSchool` and global `SchoolScope` ensuring zero cross-tenant data leakage.
- **Sprint 1.2 (Auth, Domain Engine & Admin):**
  - Multi-guard authentication (web sessions + Sanctum API tokens) with Spatie Permission roles.
  - Core `AttendanceEngineService` implementing state transitions: `present`, `late`, `absent`, and `excused` according to daily schedule cutoff rules.
  - Filament 4 administration panels for Student, Staff, Attendance, and Leave Request management.
- **Sprint 1.3 (Scanner API & React 19 PWA):**
  - Kiosk endpoint `/scan` built with React 19 and Inertia.js v3.
  - Offline roster caching and FIFO offline outbox powered by Dexie.js (IndexedDB).
  - Audio synthesizer feedback (success chime, error tone, text-to-speech student name greeting).
  - Batch ingest endpoint `POST /api/v1/scanner/ingest` handling up to 50 items per payload.
- **Sprint 1.4 (Realtime Broadcasting & Notifications):**
  - Realtime event broadcasting via Laravel Reverb on private channels (`admin.school.{id}`).
  - Asynchronous FCM v1 push notification queue alerting parents immediately upon student check-in/out.
  - Parent REST API (`/api/v1/parent/*`) for child attendance history, leave submission, and profile views.
- **Sprint 1.5 (Parent Mobile App Client & Hardening):**
  - NativePHP Mobile 4.6 client (`school-epresence-mobile`) with embedded SQLite cache.
  - Scheduled automated cutoff command (`php artisan attendance:mark-absent`) to mark unverified students absent at daily cutoff time.
  - Comprehensive end-to-end chaos tests validating network drops, duplicate wedge bursts, and delayed outbox sync.

### Phase 2 — Operational Enhancements (Sprints 2.1 - 2.5)
- **Sprint 2.1 (Scanner Kiosk Enhancements):**
  - Operator PIN authorization modal for restricted kiosk operations.
  - Offline manual search dialog allowing kiosk operators to search students by name or NISN without a physical card.
  - Manual attendance marking directly from kiosk with reason logging.
  - Live classroom counter dashboard displaying real-time present vs. absent ratios.
- **Sprint 2.2 (Anomaly Detection & School Announcements):**
  - `AnomalyDetectionService` detecting:
    - *Rapid re-tap* (< 60 seconds duplicate scan).
    - *Impossible travel* (physically impossible transit between distant gates).
    - *Out-of-schedule check-in* (scans outside school operating hours).
  - Admin anomaly review and resolution queue in Filament.
  - Multi-target school announcement engine (`php artisan broadcast:announcement`) delivering targeted newsfeeds to parents and staff.
- **Sprint 2.3 (Parent Kabar Feed & Staff Self-View):**
  - Parent mobile announcements feed with offline caching and read-receipt tracking.
  - Staff self-view attendance portal allowing teachers and staff to inspect their own check-in history.
- **Sprint 2.4 (Timetable & Classroom Roll Call):**
  - Class timetable structure (subjects, teaching periods, classroom assignments).
  - Gate check-in derivation: gate arrival automatically marks the student present for Period 1.
  - Teacher roll-call API allowing subject teachers to record hourly attendance changes in classroom.
- **Sprint 2.5 (QA Regression & Asset Optimization):**
  - Full end-to-end regression pass and Vite bundle optimization.

### Phase 3 — Biometric Enrolment & Multi-Driver Gate Recognition
- **Sprint 3.1 (Biometric Consent & Deletion Pipeline):**
  - Legal compliance (§11.4 & AC-12): explicit biometric consent tracking (`granted`, `revoked`).
  - Strict server-side enrolment gate: templates cannot be saved without an active signed consent record.
  - Automated deletion pipeline: revoking consent marks biometric templates as `revoked` and purges data while preserving RFID card functionality so students are never locked out of school gates.
- **Sprint 3.2 (Fingerprint Driver & Local Hardware Bridge):**
  - `FingerprintEnrolmentService` storing encrypted template payloads.
  - Web biometric driver connecting to a local hardware daemon via WebSocket (`ws://127.0.0.1:8282`).
- **Sprint 3.3 (Face Recognition Driver & Coordinator):**
  - `FaceEnrolmentService` with strict consent enforcement and feature vector storage.
  - Browser camera MediaStream face recognition driver.
  - `MultiDriverCoordinator` uniting RFID, fingerprint, and face recognition with automatic seamless fallback to RFID if biometrics fail or hardware is disconnected.

### Phase 4 — Multi-School Platform Activation
- **Sprint 4.1 (School Provisioning & Super-Admin):**
  - Automated provisioning command `php artisan school:provision` creating school tenant, encryption pepper, default administrator, academic calendar, and standard 5-day schedules.
  - Platform super-admin role (`isSuperAdmin()`) with cross-school governance and context switching.
  - Filament `SchoolResource` with timezone, locale, and tenant configuration.
- **Sprint 4.2 (Guardian Multi-School Identity & Switcher):**
  - Support for single parent account managing children enrolled across different schools.
  - Cross-school child switcher with visual school badges in NativePHP mobile app.
  - Aggregated parent announcement feed merging broadcasts across all relevant schools.
- **Sprint 4.3 (Tenant Data Export, Hardening & Penetration Testing):**
  - GDPR/compliance export command `php artisan school:export {school_id}` generating portable JSON archives with sanitized biometrics.
  - Multi-tenant boundary pen-test suite (`MultiSchoolTenantIsolationPenTest`) verifying zero data bleed across API routes, scanner ingest, database scopes, and Reverb broadcast channels.

---

## 3. How to Deal With It (Operational Guide & Runbook)

### A. Day-to-Day Operations & CLI Tooling

#### 1. Provisioning a New School
To onboard a new school into the cluster, run the provisioning command:
```bash
php artisan school:provision \
  --code="SMPN1" \
  --name="SMP Negeri 1 Jakarta" \
  --admin-email="admin@smpn1.sch.id" \
  --admin-name="Administrator SMPN 1" \
  --timezone="Asia/Jakarta"
```
*What this does automatically:*
- Creates the `schools` tenant record with a unique salt pepper.
- Creates the default Academic Year (`2026/2027`) and Semester 1 term.
- Seeds default Monday–Friday check-in (06:30–07:15) and check-out (14:00–15:30) schedules.
- Provisions the school administrator user with the `school_admin` role.

#### 2. Exporting School Data (Auditing or Offboarding)
To export all data for a specific school without exposing raw biometric vectors:
```bash
php artisan school:export SMPN1 --output=storage/app/exports/smpn1_export.json
```

#### 3. Broadcasting School-Wide Announcements
To dispatch an announcement with instant push notifications:
```bash
php artisan broadcast:announcement \
  --school=SMPN1 \
  --title="Upacara Hari Pahlawan" \
  --body="Seluruh siswa wajib mengenakan seragam lengkap pada hari Senin." \
  --target=all
```
*(Target options: `all`, `students`, `guardians`, `staff`)*

---

### B. Gate Scanner Kiosk Setup & Hardware Bridge

#### 1. Kiosk Station Requirements
- **Device:** Touchscreen Android tablet (v10+), Windows 10/11 mini-PC, or Linux mini-PC mounted at the entrance gate.
- **Barcode/RFID:** Any standard USB Plug-and-Play keyboard-wedge reader (13.56MHz Mifare or 125kHz EM-ID).
- **Network:** Connected to local Wi-Fi or Ethernet. Kiosk operates seamlessly offline if connection drops.

#### 2. Launching the Kiosk
1. Navigate to `https://<your-school-domain>/scan` in Chrome or Edge.
2. Log in with the registered Scanner Operator PIN or Device Token.
3. Tap **Install PWA** or enter Fullscreen mode (F11).

#### 3. Operating the Local Biometric WebSocket Bridge (Fingerprint / Face)
When biometric USB scanners (e.g. DigitalPersona or ZKTeco) are connected to the gate terminal:
1. Ensure the local bridge daemon is running on port `8282`:
   ```bash
   python3 scripts/biometric_bridge.py --port=8282
   ```
2. The React kiosk `FingerprintDriver` automatically connects to `ws://127.0.0.1:8282`.
3. If the bridge daemon stops or is unplugged:
   - The kiosk UI shows a subtle warning indicator (`Biometrics offline, RFID active`).
   - The `MultiDriverCoordinator` seamlessly directs all students to tap their RFID cards with zero disruption.

---

### C. Parent Mobile App Deployment & Sync

#### 1. Architecture & Local Storage
The parent mobile app (`school-epresence-mobile`) is built on NativePHP Mobile 4.6. It keeps an offline SQLite database for instant startup:
- Child attendance cards and historical logs are cached locally.
- When network is restored, `SchoolApiClient` reconciles remote updates via `GET /api/v1/parent/children`.

#### 2. Multi-School Children Switching
- If a parent has children in different schools (e.g., Child A at *SDN 01* and Child B at *SMPN 02*):
  - The app displays school badge chips on each child card.
  - Tapping a child dynamically switches the active view, loading the respective school's attendance logs, schedule rules, and announcements.

---

### D. Scheduled Daemons & Background Workers

In production, run the following background workers via `systemd` or `supervisord`:

#### 1. Queue Worker (FCM & Event Processing)
```ini
[program:school-queue]
command=php /var/www/school-epresence/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
```

#### 2. Reverb WebSocket Server
```ini
[program:school-reverb]
command=php /var/www/school-epresence/artisan reverb:start --host=0.0.0.0 --port=8080
autostart=true
autorestart=true
user=www-data
```

#### 3. Laravel Scheduler (Cron)
Add this single entry to the server crontab:
```cron
* * * * * cd /var/www/school-epresence && php artisan schedule:run >> /dev/null 2>&1
```
*Tasks handled by scheduler:*
- `attendance:mark-absent` (runs daily at schedule cutoff to transition pending students to `absent`).
- `attendance:detect-anomalies` (evaluates rapid re-taps and travel anomalies).

---

## 4. Technical Gotchas, Edge Cases & How We Solved Them

| Issue / Gotcha | Why It Happens | How We Solved It ("How to Deal With It") |
|---|---|---|
| **SQLite Date Field Casting Mismatch** | When Eloquent models cast `date` to `datetime`, checking `$query->where('date', $date)` fails in SQLite tests because the database stores `2026-10-21 00:00:00`. | **Always use `$query->whereDate('date', $date)`**. In test assertions and timetable matching, compare standardized strings using `$dayRecord->in_time->format('H:i:s')`. |
| **Cross-School Guardian Scope Bleed** | Eloquent's global `SchoolScope` on `Guardian` prevents a multi-school parent from seeing their children enrolled in other schools. | Use `whereHas('guardians', fn ($q) => $q->withoutSchoolScope()->whereIn('guardians.id', $guardianIds))` in `ParentApiController`. This enables cross-school child resolution while keeping tenant isolation airtight everywhere else. |
| **Ambient Tenant State in Background Ingest** | If multiple kiosks from different schools submit batch syncs concurrently, an un-scoped queue worker could process events under the wrong school context. | In `EventIngestService::ingest(array $payload, Device $device)`, we explicitly invoke `app(CurrentSchool::class)->set($device->school_id)`. This forces every batch to run strictly within the authenticated device's school tenant scope. |
| **Biometric Revocation Without Gate Lockout** | If a parent revokes biometric consent (§11.4), deleting student credentials could prevent the student from entering school. | When biometric consent is revoked, `BiometricConsentService` sets `status = 'revoked'` exclusively on `fingerprint` and `face` records. It leaves `rfid_card` untouched, allowing students to continue using cards uninterrupted. |
| **Kiosk Wedge Keystroke Bursts** | USB RFID readers emulate rapid keyboard strokes followed by `Enter`. Unstable card swipes or nervous re-tapping can fire 3-4 identical scans in under a second. | Kiosk applies client-side debounce (1,000ms lock) plus local Dexie deduplication. If duplicate scans reach the server, the unique database index on `(school_id, client_event_id)` absorbs them idempotently. |
| **Dual Vite Entrypoints Collision** | Standard Inertia app and high-throughput offline PWA kiosk have different asset dependencies. Loading admin bundles on tablets degrades kiosk performance. | Configured multi-input build in `vite.config.ts`: `resources/js/app.tsx` for web/admin and `resources/js/scan/app.tsx` for `/scan` kiosk. Built bundles are fully decoupled. |

---

## 5. Troubleshooting Guide & Failure Matrix

### Scenario 1: Kiosk Screen Shows "Device Not Authorized (403)"
- **Cause:** The tablet's Sanctum bearer token expired or lacks required abilities.
- **Resolution:**
  1. Go to Filament Admin → **Devices**.
  2. Select the gate device and click **Regenerate Token**.
  3. Ensure token capabilities include both `scanner:ingest` and `scanner:sync`.
  4. On the tablet, enter the kiosk Settings screen and scan the new pairing QR code.

### Scenario 2: Biometric Scanner Not Responding on Kiosk
- **Cause:** Local bridge daemon (`biometric_bridge.py`) is stopped or USB driver was reset.
- **Resolution:**
  1. Check terminal running bridge daemon: `curl http://127.0.0.1:8282/status`.
  2. If down, restart the service: `systemctl restart school-biometric-bridge`.
  3. Note: The kiosk remains fully operational using RFID cards during bridge downtime.

### Scenario 3: Attendance Marked "Late" Incorrectly
- **Cause:** Server timezone or school operating schedule misconfigured.
- **Resolution:**
  1. Check school timezone in Filament Admin → **Schools** (e.g. `Asia/Jakarta`).
  2. Inspect the schedule for the current day in **Schedules** tab. Ensure `late_cutoff_time` matches school policy.
  3. Run `php artisan config:clear` if `.env` timezone settings were modified.

### Scenario 4: Parent Mobile App Not Receiving Push Notifications
- **Cause:** Device FCM token expired or Firebase credentials misconfigured.
- **Resolution:**
  1. Verify Firebase service account JSON is present at `storage/app/firebase-credentials.json`.
  2. In database, check `fcm_tokens` table for the guardian's user ID.
  3. The system automatically purges `UNREGISTERED` tokens upon failed attempts. The mobile app refreshes its token on next launch.

---

## 6. Codebase Directory & File Reference Index

### Primary Backend Repository (`school-epresence`)
```
app/
├── Console/Commands/
│   ├── ExportSchoolDataCommand.php        # php artisan school:export
│   ├── MarkAbsentStudentsCommand.php       # php artisan attendance:mark-absent
│   └── ProvisionSchoolCommand.php          # php artisan school:provision
├── Domain/
│   ├── Attendance/
│   │   ├── Services/AttendanceEngineService.php  # State transition engine
│   │   ├── Services/AnomalyDetectionService.php  # Rapid tap & travel fraud rules
│   │   └── Services/EventIngestService.php       # Kiosk batch ingest & sync
│   ├── Biometrics/
│   │   ├── Drivers/FingerprintDriver.php         # WS bridge client (8282)
│   │   ├── Drivers/FaceDriver.php                # Camera MediaStream matcher
│   │   ├── Drivers/MultiDriverCoordinator.php    # Fallback coordinator
│   │   └── Services/BiometricConsentService.php  # GDPR/Privacy deletion pipeline
│   ├── Roster/                                   # Students, guardians, classes
│   └── Tenancy/
│       ├── CurrentSchool.php                     # Tenant context singleton
│       └── Scopes/SchoolScope.php                # Global row-level isolation
├── Filament/Resources/                           # Administrative backoffice
├── Http/Controllers/Api/
│   ├── ParentApiController.php                   # Parent app REST endpoints
│   └── ScannerApiController.php                  # Kiosk roster & ingest endpoints
resources/
├── js/
│   ├── Pages/Scan.tsx                            # React 19 scanner kiosk root
│   ├── scan/
│   │   ├── db.ts                                 # Dexie.js IndexedDB schema
│   │   ├── sync.ts                               # Outbox FIFO batch syncer
│   │   └── audio.ts                              # Speech synthesis & audio chime
```

### Parent Mobile Repository (`school-epresence-mobile`)
```
app/
├── Http/Controllers/
│   └── DashboardController.php                   # Child switcher & cards
├── Services/
│   └── SchoolApiClient.php                       # Sync client with local SQLite cache
resources/views/
├── dashboard/index.blade.php                     # Mobile UI with school badge chips
└── biometric/consent.blade.php                   # §11.4 Biometric consent form
```

### Quality Assurance Verification Commands
```bash
# Backend test suite (99 tests)
php artisan test --compact

# Mobile client test suite (11 tests)
cd ../school-epresence-mobile && php artisan test --compact

# Code style formatting (Pint)
vendor/bin/pint --format agent

# Production frontend compilation
npm run build
```

---
*Document generated as the permanent reference manual for SchoolAbsen operations, architecture, and maintenance.*
