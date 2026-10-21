# Product Requirements Document (PRD) — Feature Addendum
## Access Control, Card Registration & Language (SchoolAbsen)

| Field | Value |
|---|---|
| Document status | Draft v0.1 |
| Last updated | 2026-10-21 |
| Parent documents | `PRD-school-attendance-system.md` (v0.2), `PROJECT_SUMMARY.md` (current implementation baseline) |
| Applies to | Backend + Filament panel (`school-epresence`), Scanner kiosk (`/scan`), Parent mobile app (`school-epresence-mobile`) |

### Features in this addendum
| # | Feature | Summary |
|---|---|---|
| **A** | **User & Role Access** | Role/permission management for the Filament panel with **Filament Shield**, and custom permissions for API access with **spatie/permission** |
| **B** | **Card Registration** | Register, replace, block and manage RFID cards for **students, teachers and staff** from the panel, the kiosk, and (limited) the parent app |
| **C** | **Language** | Panel language switching with **Filament Language Switch**; a **friendly Indonesian** voice for the mobile app and push notifications |

---

## 1. Context & Baseline

This addendum builds on what already exists (see `PROJECT_SUMMARY.md`). Assumptions to verify at implementation start:

| Area | Current state (per project summary) |
|---|---|
| Stack | Laravel 12, Filament 4, React 19 + Inertia kiosk at `/scan`, NativePHP Mobile app (Blade views, SQLite cache) |
| Roles | Spatie Permission roles already used (e.g., `school_admin`); `isSuperAdmin()` platform role exists |
| Multi-tenancy | Row-level `school_id`, `BelongsToSchool`, global `SchoolScope`, `CurrentSchool`; multi-school is active (Phase 4) |
| Device auth | Sanctum device tokens with abilities `scanner:ingest`, `scanner:sync` |
| Cards | RFID UIDs stored as per-school HMAC-SHA256 hashes (`HashRfidUidService`); identifier records with `rfid_card`, `fingerprint`, `face`; kiosk operator PIN; manual search and manual mark exist |
| Locale | Panel/kiosk have basic ID/EN scaffolding; school has `locale`/`timezone` |
| Quality gate | 110 passing tests must stay green |

> **Compatibility note:** Filament Shield and Filament Language Switch must be versions that support the installed **Filament 4** and **Laravel 12** (and Spatie Permission teams mode if chosen in §3.3). Confirm in a short spike before building (see §9).

---

## 2. Goals, Non-Goals & Success Metrics

### 2.1 Goals
1. Replace ad-hoc role checks with a **consistent, auditable permission model** across the panel and API, manageable by school admins without code changes.
2. Make **card issuance fast and error-proof** for students, teachers and staff, including bulk enrolment at the start of a school year.
3. Keep gates running safely when cards are lost: **block quickly, propagate to kiosks, never lock out a person who has other valid ways in**.
4. Offer **ID/EN everywhere** in the panel and a **warm, plain-spoken Indonesian** experience in the parent app and notifications.

### 2.2 Non-Goals
- Building a custom role UI (Shield provides it).
- Payment/fee handling for replacement cards, card printing/encoding, or card stock procurement.
- Fingerprint/face enrolment changes (covered by existing biometric consent flow).
- Languages beyond Indonesian and English (architecture stays ready for more).
- Translating **school-authored content** (announcements, leave notes) automatically.
- SSO / external identity providers.

### 2.3 Success Metrics
| Metric | Target |
|---|---|
| Role change takes effect on next request | 100% (no stale cache beyond one request) |
| Routes under `/api/v1` with no explicit authorization rule | 0 (enforced by test) |
| Time to enrol a full class of 36 students with cards (rapid mode) | ≤ 5 minutes |
| Cards registered to two active owners in one school | 0 |
| Blocked card accepted at an online kiosk | 0; offline kiosk exposure ≤ one sync interval |
| Panel strings missing a translation (ID or EN) | 0 (CI-enforced) |
| Parent-app copy reviewed against the voice guide | 100% of user-visible strings |

---

## 3. Feature A — User & Role Access

### 3.1 Problem
Access rules are currently coded per resource/role. Schools need to decide who can see, edit, export or approve things (e.g., a homeroom teacher who can approve leave but not edit cards) without a developer. API endpoints (parent, teacher roll-call, staff self-view, operator actions) need the same rigor, but they are not Filament resources, so Shield alone cannot cover them.

### 3.2 Concept: Three Layers of Access

| Layer | Question it answers | Mechanism |
|---|---|---|
| **1. Authentication / Surface** | Who are you and which surface may you use? (panel, API, kiosk) | Filament `canAccessPanel`, Sanctum tokens, device tokens |
| **2. Permission (what)** | May you perform this action on this kind of thing? | **Shield** (panel resources/pages/widgets) + **spatie/permission custom permissions** (API/custom actions) |
| **3. Data scope (which records)** | On which records? | Policies + query scopes (e.g., own classes, own children, self) layered on `SchoolScope` |

> A permission never replaces a data scope. Example: a homeroom teacher has `view_any` on attendance, but the scope limits rows to their own classes.

### 3.3 Tenancy Strategy for Roles (decision required)

| Option | Description | Pros | Cons |
|---|---|---|---|
| **A1 (recommended)** Spatie **teams mode**, `team_id = school_id` | Roles and role assignments are per school; platform `super_admin` is global (null team) | Natural fit with `CurrentSchool`; school admins customize roles safely; a user can hold different roles in different schools | Must set team context per request/job; Shield support for teams must be verified |
| **A2** Global role definitions + per-school user assignment pivot | One set of roles, `school_user_role` assignments | Simple role catalogue | Custom assignment layer; Shield UI less aligned |
| **A3** Global roles, user belongs to one school | Simplest | Breaks multi-school staff/guardians | Not acceptable given Phase 4 |

**Decision rule:** adopt A1 if the Phase-A spike shows Shield works with teams (role CRUD scoped to current school, super admin global). Otherwise fall back to A2. Record as ADR-13.

### 3.4 Roles (default catalogue, seeded per school)

| Role | Surface | Purpose | Data scope |
|---|---|---|---|
| `super_admin` (platform, global) | Panel | Cross-school governance, provisioning | All schools (explicit school context; still bound by `SchoolScope` when switched) |
| `school_admin` | Panel | Full control of one school | Whole school |
| `attendance_admin` (TU) | Panel | Daily operations, corrections, cards, reports | Whole school |
| `homeroom_teacher` | Panel + API | Own class attendance, leave approval | Own classes |
| `subject_teacher` | Panel + API | Roll call for own sessions | Own sessions/classes |
| `gate_operator` | Kiosk (operator PIN) | Scanning, manual lookup/mark, optional card registration | Own school, own device |
| `staff` | API (mobile) | Self-view of own attendance | Self |
| `guardian` | API (mobile) | Children's attendance, leave, card status | Linked children only |

Rules:
- Roles above are **system roles** (`is_system = true`): cannot be deleted; school admins may adjust permissions but can **reset to default**.
- Schools may create **custom roles** (e.g., `librarian`).
- Guardian/staff-only roles have **no panel access** (`canAccessPanel` requires at least one panel-eligible role).

### 3.5 Functional Requirements — Panel (Shield)

| ID | Requirement | Priority |
|---|---|---|
| ACC-1 | Install and configure **bezhansalleh/filament-shield**; generate permissions for all Filament resources, pages and widgets; Shield **Role resource** available to authorized users only | P0 |
| ACC-2 | Per-school roles via the tenancy strategy chosen in §3.3; Role resource only lists/edits roles of the **current school** (plus read-only view of global templates for super admin) | P0 |
| ACC-3 | Seed the default role catalogue (§3.4) per school on `school:provision` and via a migration for existing schools; idempotent | P0 |
| ACC-4 | Map existing role assignments to the new catalogue with a **dry-run + apply** command (`roles:migrate`), preserving current users' effective access | P0 |
| ACC-5 | **Super admin**: Shield super-admin gate (`Gate::before`) bypasses *permission* checks only; it must **not** bypass `SchoolScope` (cross-school access only through explicit school switch) | P0 |
| ACC-6 | Resource policies generated/maintained by Shield **compose with** existing policies and query scopes (own-class scope for teachers, etc.) | P0 |
| ACC-7 | **User resource** (Filament): name, email, phone, locale, status (`active`/`suspended`), roles, linked person (teacher/staff), last login; actions: invite, reset password, suspend/reactivate | P0 |
| ACC-8 | **Create user from staff/teacher record** action (pre-fills name/email, assigns `homeroom_teacher`/`subject_teacher`/`staff` role) | P1 |
| ACC-9 | **Privilege-escalation guards**: a user cannot grant a role/permission they do not hold; cannot assign `super_admin`; cannot remove their own last admin role; the **last `school_admin`** of a school cannot be removed/suspended | P0 |
| ACC-10 | Suspending a user **revokes all Sanctum tokens** and invalidates web sessions immediately | P0 |
| ACC-11 | Role or permission changes **take effect on the next request** (permission cache reset on change; teams context set per request/job/command) | P0 |
| ACC-12 | **Audit log** for: role created/updated/deleted, permission changes, role assignment/removal, user status change, failed authorization attempts on sensitive actions | P0 |
| ACC-13 | Role form groups permissions into readable sections (Master Data, Attendance, Leave, Cards, Reports, Devices, Settings, **API & Custom**) with search | P1 |
| ACC-14 | "**Reset role to default**" action for system roles with a diff preview | P1 |
| ACC-15 | "**View as role**" permission preview (read-only matrix of what a role can do), no impersonation in v1 | P2 |
| ACC-16 | Optional multi-factor authentication for admin roles (Filament built-in MFA if available) | P2 |

### 3.6 Functional Requirements — API & Custom Permissions (spatie/permission)

| ID | Requirement | Priority |
|---|---|---|
| ACC-20 | Define a **permission registry in code** (backed enum, e.g., `ApiPermission`) as the single source of truth for custom permissions; naming convention `api.<area>.<resource>.<action>` (e.g., `api.parent.leave.create`) and `<domain>.<action>` for non-resource panel actions (e.g., `identifier.block`) | P0 |
| ACC-21 | `permissions:sync` artisan command (idempotent, run on deploy and `school:provision`) creates missing custom permissions, reports orphaned ones, never silently deletes permissions in use | P0 |
| ACC-22 | Custom permissions appear in the Shield role form under **"API & Custom"** using Shield's custom-permission mechanism (verify in installed version) so one UI manages both | P0 |
| ACC-23 | **Single guard strategy:** all permission records use one guard name (e.g., `web`) and the `User` model pins it, so users authenticated via Sanctum resolve the same permissions as in the panel | P0 |
| ACC-24 | Every `/api/v1` route (except public auth routes) declares authorization: **user routes** use permission middleware/Gate; **device routes** keep Sanctum **abilities** (`scanner:*`). A **route audit test** fails the build if any route lacks one | P0 |
| ACC-25 | **Operator actions on kiosk** (manual mark, card registration) require an operator identity: PIN verification issues a **short-lived operator token** whose abilities = the operator user's permissions ∩ kiosk-allowed set; device token alone is insufficient | P0 |
| ACC-26 | Standard `403` JSON error: `{ "code": "permission_denied", "message": "...", "required": "api.parent.leave.create" }` (message localized; `required` only for authenticated users, never for unauthenticated) | P0 |
| ACC-27 | `GET /api/v1/me` returns user, roles, **effective permissions (capabilities)**, linked person/guardian, school context and locale — for UI gating only; the server remains authoritative | P0 |
| ACC-28 | Mobile app hides/disables actions the user lacks (from `/me`), refreshes capabilities on launch/resume, and on any `403 permission_denied` re-fetches `/me` | P1 |
| ACC-29 | Feature tests for each custom permission: allowed, denied, cross-school denied, suspended user denied | P0 |
| ACC-30 | Guardian and staff API access remains **scope-bound** (linked children / self) in addition to permission checks | P0 |

### 3.7 Default Permission Matrix (starting point, adjustable per school)

Legend: ● allowed, ◐ allowed within data scope, ○ not allowed

| Capability | school_admin | attendance_admin | homeroom_teacher | subject_teacher | gate_operator | staff | guardian |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| Manage users & roles | ● | ○ | ○ | ○ | ○ | ○ | ○ |
| Manage master data (students, staff, classes) | ● | ● | ○ | ○ | ○ | ○ | ○ |
| View attendance (panel) | ● | ● | ◐ own classes | ◐ own classes | ○ | ○ | ○ |
| Correct attendance | ● | ● | ○ | ○ | ○ | ○ | ○ |
| Approve/reject leave | ● | ● | ◐ own classes | ○ | ○ | ○ | ○ |
| Roll call (API) | ○ | ○ | ◐ | ◐ own sessions | ○ | ○ | ○ |
| Register / replace cards | ● | ● | ○ | ○ | ◐ (if granted) | ○ | ○ |
| Block / reinstate cards | ● | ● | ○ | ○ | ○ | ○ | ○ |
| Card owner lookup | ● | ● | ○ | ○ | ◐ (if granted) | ○ | ○ |
| Reports & exports | ● | ● | ◐ own classes | ○ | ○ | ○ | ○ |
| Devices & settings | ● | ◐ devices only | ○ | ○ | ○ | ○ | ○ |
| Kiosk scanning / manual lookup | ○ | ○ | ○ | ○ | ● | ○ | ○ |
| Own attendance (mobile) | ○ | ○ | ○ | ○ | ○ | ● | ○ |
| Children's attendance, leave, card status (mobile) | ○ | ○ | ○ | ○ | ○ | ○ | ◐ linked children |

### 3.7.1 Acceptance Criteria — Feature A
| # | Criterion |
|---|---|
| A-AC-1 | A school admin can create a custom role, tick permissions in the Shield UI, assign it to a user, and the user's panel/API access changes on the next request |
| A-AC-2 | Removing a permission from a role immediately causes `403` on the corresponding API endpoint and hides the panel action |
| A-AC-3 | A homeroom teacher with `view_any` attendance sees **only** their own classes' rows (scope test) |
| A-AC-4 | A role in school A is invisible and unassignable in school B (isolation test); a user with roles in both schools gets the correct permissions per school context |
| A-AC-5 | Super admin can reach another school only via explicit switch; queries remain school-scoped |
| A-AC-6 | Escalation attempts (granting a permission you don't hold, assigning `super_admin`, removing the last `school_admin`) are rejected and audited |
| A-AC-7 | Suspending a user invalidates their existing API tokens and web session |
| A-AC-8 | Route audit test passes: no unguarded `/api/v1` route |
| A-AC-9 | `roles:migrate --dry-run` lists changes; `--apply` keeps every existing user's effective access (regression suite of 110 tests remains green) |
| A-AC-10 | `permissions:sync` run twice produces no changes; orphan permissions are reported, not deleted |

---

## 4. Feature B — Card Registration (Staff, Teachers, Students)

### 4.1 Problem
Cards are the primary identifier today. Schools need an efficient way to issue cards in bulk, handle lost/damaged cards, and clean up after graduation or resignation — for **students and staff/teachers alike** — without exposing raw card numbers or locking people out.

### 4.2 Card Lifecycle

```mermaid
stateDiagram-v2
    [*] --> unassigned: Card scanned into inventory / unknown card captured
    unassigned --> active: Assigned to a person
    active --> suspended: Guardian/admin temporary hold
    suspended --> active: Reinstated by admin
    active --> blocked: Lost / stolen / misuse
    suspended --> blocked: Confirmed lost
    active --> replaced: New card issued to same person
    blocked --> replaced: New card issued
    active --> retired: Graduated / resigned / returned
    blocked --> retired: Written off
    replaced --> retired: (automatic)
    retired --> unassigned: Card returned to stock (optional, history kept)
```

| Status | Scan result at gate | Notes |
|---|---|---|
| `unassigned` | "Card not registered" → recorded as unknown-card event, appears in **Unassigned cards** queue | person_id is null |
| `active` | Normal attendance | One per person per type |
| `suspended` | Rejected (`card_suspended`) with friendly message; operator can use manual lookup | Temporary, reversible |
| `blocked` | Rejected (`card_blocked`); flagged to admin | Lost/stolen/misuse |
| `replaced` / `retired` | Rejected (`card_inactive`) | History retained |

### 4.3 Business Rules

| ID | Rule |
|---|---|
| CRD-R1 | A person has **at most one active card per type** (`rfid`). Students, teachers and staff follow the same rule |
| CRD-R2 | A card (hash) can be **active for only one person per school**. Registering a card that is active elsewhere is rejected with the current owner's masked name shown only to users with `identifier.lookup_owner` |
| CRD-R3 | **Replacement is atomic**: new card becomes `active`, previous active card becomes `replaced` in one transaction, with reason and actor recorded |
| CRD-R4 | Raw UIDs are **never stored or logged**; hashing (per-school pepper) happens server-side at registration; kiosk transmits the UID only over TLS to the registration endpoint |
| CRD-R5 | UID normalization (case, byte order, length) uses the school's **reader profile** so panel, kiosk and import produce identical hashes |
| CRD-R6 | A person marked inactive/graduated/resigned triggers **automatic retirement** of their cards (scheduled job + manual action), with a configurable grace period |
| CRD-R7 | Retired/replaced cards can be **re-assigned to a new person** (stock reuse); uniqueness applies to non-retired records only; full history is preserved |
| CRD-R8 | **As-of evaluation:** on ingest, card status is evaluated using status history at the event's device timestamp. Scans accepted offline before a block took effect are kept but flagged `used_after_block_sync` if the block predates the event |
| CRD-R9 | Every status change records actor, channel (`admin`, `kiosk`, `import`, `rapid`, `parent_report`, `system`), reason and timestamp in `identifier_status_history` |
| CRD-R10 | A card lookup ("who owns this card?") is a **sensitive action**: permission-gated, rate-limited and audited |
| CRD-R11 | Biometric identifiers remain governed by the consent rules; blocking an RFID card never touches biometric records and vice versa |

### 4.4 Functional Requirements — Admin Panel (Filament)

| ID | Requirement | Priority |
|---|---|---|
| CRD-1 | **Cards** relation manager on Student and Staff/Teacher records: list cards with status, issue date, channel, label; actions: Assign, Replace, Suspend, Block, Reinstate, Retire | P0 |
| CRD-2 | **Assign by scanning:** focused input captures the keyboard-wedge UID, shows a clear "ready" state, hashes server-side, handles duplicates (CRD-R2) with an actionable message | P0 |
| CRD-3 | **Assign manually:** type/paste card number or UID (masked input with show toggle) for readers that can't be used on that machine | P1 |
| CRD-4 | **Printed card number (`card_number`/label):** optional human-readable number printed on the card, searchable in the panel (UID itself stays hashed and unsearchable) | P0 |
| CRD-5 | **Replace flow:** choose reason (lost, damaged, stolen, other), scan new card, confirm summary (old → new), optional note; old card moves to `replaced`/`blocked` depending on reason | P0 |
| CRD-6 | **Rapid enrolment mode:** pick a class (or staff group); the screen shows persons **without an active card**; the focused scan input assigns to the highlighted person and **auto-advances**; duplicate and error feedback inline; progress counter; resumable | P0 |
| CRD-7 | **Batch intake (inventory):** scan many blank cards into stock (`unassigned`) with a batch name and date; later assign by scan or by `card_number` | P1 |
| CRD-8 | **Unassigned cards queue:** unknown-card scan events grouped by hash (count, first/last seen, device); actions: assign to person, ignore, mark as noise | P0 |
| CRD-9 | **CSV/XLSX import** of card assignments (person identifier NIS/NIP + card UID or card_number); validation preview; row-level error report; uploaded file's raw UIDs are deleted after processing | P1 |
| CRD-10 | **Card owner lookup** page: scan a card to see the owner and status (permission `identifier.lookup_owner`, audited) | P1 |
| CRD-11 | **Bulk block/retire** actions on selection (e.g., end of year) with confirmation and reason | P1 |
| CRD-12 | Reports: persons without cards (by class/role), cards issued per period, replacements per person (abuse signal), unassigned/unknown scans, blocked-card usage attempts; export XLSX/CSV | P1 |
| CRD-13 | Reader profile settings (per school): normalization options, test field to verify a reader's output without saving | P0 |
| CRD-14 | Notifications to the guardian when a **student's card is replaced, blocked or reinstated** (configurable per school) | P2 |
| CRD-15 | Persons list shows a **card status badge** (none / active / suspended / blocked) with a filter | P0 |

### 4.5 Functional Requirements — Scanner Kiosk (`/scan`)

| ID | Requirement | Priority |
|---|---|---|
| CRD-20 | **Unknown card feedback:** red "Card not registered" screen (existing behavior) with, for permitted operators, a **Register** button | P0 |
| CRD-21 | **Registration mode** (operator PIN + permission `api.operator.register_card`): search person (offline cache) → tap card → confirm → submit | P1 |
| CRD-22 | Registration is **online-only in v1**; if offline, the UI says so and offers to save the card as `unassigned` (captured unknown scan) for later linking by an admin | P0 |
| CRD-23 | **Blocked/suspended card feedback:** distinct, friendly message and a prompt to use manual lookup so the person can still enter and the event is recorded | P0 |
| CRD-24 | Card status changes propagate via delta sync + `SnapshotInvalidated` (realtime/FCM data message); kiosk shows "last card update" time in settings | P0 |
| CRD-25 | Offline registration queue (conflict-aware) | P2 |

### 4.6 Functional Requirements — Parent App

| ID | Requirement | Priority |
|---|---|---|
| CRD-30 | Child detail shows **card status** (active / paused / blocked / none) and issue date (no UID, no card number beyond the printed label) | P1 |
| CRD-31 | **Report lost card:** guardian confirms → card becomes `suspended` immediately (channel `parent_report`), school staff notified (Filament notification + inbox item), guardian sees next steps | P1 |
| CRD-32 | Guardian cannot reinstate a card; only school staff can (prevents misuse and keeps the audit clean) | P0 |
| CRD-33 | While a card is suspended, the app explains how the child can still be recorded (manual check-in at the gate) | P1 |
| CRD-34 | All card screens work offline from cache; the lost-card report is queued with `client_request_id` if offline and clearly labeled "waiting to send" | P1 |

### 4.7 API Surface (new/changed)

| Method | Endpoint | Auth / Permission | Description |
|---|---|---|---|
| POST | `/api/v1/scanner/registration/assign` | Device token + operator token; `api.operator.register_card` | Assign a scanned card to a person (online) |
| GET | `/api/v1/scanner/registration/candidates?q=` | Device + operator token | Search persons without active card |
| GET | `/api/v1/parent/children/{id}/cards` | Guardian scope; `api.parent.cards.view` | Card status for a child |
| POST | `/api/v1/parent/children/{id}/cards/report-lost` | Guardian scope; `api.parent.cards.report` | Suspend card (idempotent via `client_request_id`) |
| GET | `/api/v1/scanner/sync` (existing) | Device ability | Includes status changes and tombstones for cards |

Panel operations use Filament actions (Livewire), authorized by Shield/custom permissions (`identifier.*`).

### 4.8 Data Model Changes

| Table | Change |
|---|---|
| `identifiers` | Add/ensure: `card_number` (nullable, indexed per school), `status` enum extended (`unassigned`, `active`, `suspended`, `blocked`, `replaced`, `retired`), `person_id` **nullable** (for unassigned), `assigned_at`, `assigned_by`, `registration_channel`, `status_reason`, `status_changed_at`, `status_changed_by`, `batch_id` (nullable) |
| `identifier_status_history` (new) | `id`, `school_id`, `identifier_id`, `from_status`, `to_status`, `reason`, `actor_type/actor_id`, `channel`, `created_at` — backs as-of evaluation and audit |
| `card_batches` (new) | `id`, `school_id`, `name`, `quantity`, `received_at`, `created_by` |
| `card_reports` (new) | `id`, `school_id`, `identifier_id`, `reported_by_guardian_id`, `client_request_id` (unique), `reason`, `status` (`open`/`resolved`), `resolved_by`, `resolved_at` |
| Unique constraints | Partial unique on `(school_id, credential_hash)` for statuses in (`unassigned`,`active`,`suspended`,`blocked`); partial unique on `(person_id, type)` where `status = active` |
| `schools.settings` | Reader profile, replacement notify toggle, retire grace days |

### 4.9 Acceptance Criteria — Feature B
| # | Criterion |
|---|---|
| B-AC-1 | Admin registers a card to a student, a teacher and a staff member by scanning; hashes are stored, no plaintext UID appears in DB, logs or error tracker |
| B-AC-2 | Registering a card already active for another person is rejected; the owner is revealed only to users with `identifier.lookup_owner` |
| B-AC-3 | Replacement leaves exactly one `active` card and one `replaced`/`blocked` card, with history rows (reason, actor, channel) |
| B-AC-4 | Rapid enrolment completes a class of 36 in ≤ 5 minutes in a timed usability test, with auto-advance and inline duplicate handling |
| B-AC-5 | Blocking a card in the panel causes an online kiosk to reject it within the realtime/sync window; an offline kiosk's later-synced scan from before the sync is flagged `used_after_block_sync` |
| B-AC-6 | Guardian "report lost" suspends the card, notifies staff, is idempotent on retry, and cannot be reversed by the guardian |
| B-AC-7 | Suspending/blocking an RFID card never alters fingerprint/face records; a suspended student can still be recorded via manual lookup |
| B-AC-8 | Setting a student to graduated retires their cards after the grace period; the retired card can later be assigned to a new student |
| B-AC-9 | CSV import with 500 rows reports per-row errors, processes valid rows, and leaves no raw UIDs stored afterward |
| B-AC-10 | Reader profile test field produces the same hash as the kiosk for the same physical card |
| B-AC-11 | Users without the relevant permissions cannot see or invoke card actions (panel and API); cross-school access is denied |

---

## 5. Feature C — Language

### 5.1 Problem
The panel needs a real language switch for staff who work in Indonesian or English. The parent app currently reads like a system (formal, technical labels); parents respond better to short, warm, plain language.

### 5.2 Locales & Precedence

| Surface | Supported locales | Default |
|---|---|---|
| Filament panel | `id`, `en` | School default locale, falling back to `id` |
| Scanner kiosk | `id`, `en` | School default locale |
| Parent app | `id` (**friendly**), `en` | Device language if supported, else `id`; user can change in Profile |
| Push notifications | `id`, `en` | Guardian's saved locale |
| Exports / PDF reports | `id`, `en` | Requesting user's locale (overridable in export dialog) |

**Precedence:** explicit user choice → school default (`schools.locale`) → app fallback (`id`). Dates, times and numbers are formatted by locale (`id`: `21 Okt 2026`, 24-hour time `06.58`/`06:58` per school setting).

### 5.3 Functional Requirements — Panel

| ID | Requirement | Priority |
|---|---|---|
| LNG-1 | Install and configure **bezhansalleh/filament-language-switch** with locales `id` and `en`, readable labels and flags/labels per design, shown in the panel top bar (and on the login page) | P0 |
| LNG-2 | Persist the choice to `users.locale`; apply it in middleware on every panel request; sync with session for guests (login page) | P0 |
| LNG-3 | All custom panel text (resources, pages, widgets, actions, notifications, table columns, empty states, validation attributes) uses translation keys; **enum labels** are translatable (labels via Filament's label contracts) | P0 |
| LNG-4 | Shield screens (role/permission labels) translated; permission **display names** are translated while keys stay stable | P1 |
| LNG-5 | Carbon/number locale set per request so dates/times in tables, charts and exports follow the user's locale | P0 |
| LNG-6 | **Translation completeness test** (CI): every key used in code exists in both `lang/id` and `lang/en`; no empty values; no unused keys over a threshold | P0 |
| LNG-7 | School setting **default locale** applied to new users and kiosks | P0 |
| LNG-8 | Emails and database notifications to panel users render in the recipient's locale | P1 |
| LNG-9 | Exports/PDF use the chosen locale with localized headings and status labels | P1 |

### 5.4 Functional Requirements — Parent App ("Friendly Indonesian")

| ID | Requirement | Priority |
|---|---|---|
| LNG-20 | Create a **custom friendly Indonesian locale** (`id`) for the mobile app: every user-visible string reviewed against the **Voice & Tone Guide** (§5.6) | P0 |
| LNG-21 | English (`en`) version with matching tone (warm, plain) | P0 |
| LNG-22 | Language setting in Profile (Bahasa Indonesia / English); saved locally and synced to the server (`PUT /api/v1/me/preferences`) so **push notifications use the same language and voice** | P0 |
| LNG-23 | **Personal address preference:** how the app addresses the guardian (`Ayah`, `Bunda`, `Bapak`, `Ibu`, or just the first name); asked during onboarding, editable later; used via a `{address}` token | P1 |
| LNG-24 | **Child nickname:** optional short name (`persons.nickname`, editable by admin) used in copy and push (falls back to first name) | P1 |
| LNG-25 | Push notification templates (check-in, late, check-out, absent, leave decisions, announcements prefix, card reports) rewritten in the friendly voice, localized server-side | P0 |
| LNG-26 | Friendly, actionable **error, empty, offline and permission** states (no raw exception text, no status codes) | P0 |
| LNG-27 | Pluralization and variable handling that reads naturally in Indonesian (no awkward "1 hari(s)"), including time and date phrases | P1 |
| LNG-28 | Optional **tone toggle per school** (`Santai` friendly / `Resmi` formal) using an alternate copy set; default `Santai` | P2 |
| LNG-29 | Pseudo-localization and text-expansion test pass for all screens (no clipped buttons/labels at 130% text size) | P1 |
| LNG-30 | Copy deck maintained as a reviewable artifact (spreadsheet/markdown) with owners and sign-off; changes go through the same PR review | P1 |

### 5.5 Scope Notes
- School-authored content (announcements, leave notes) is displayed **as written**; only app chrome and system-generated messages are localized.
- Kiosk strings follow ID/EN but use **short operational wording** (not the parent-app tone); the card feedback messages in §4.5 are kiosk strings.
- Server-generated messages returned to the app (`message` fields) are localized by `Accept-Language`/user locale; the app prefers its own keys when a machine `code` is present.

### 5.6 Voice & Tone Guide (Indonesian, parent app)

**Principles**
1. **Hangat tapi sopan** — warm, never slangy; parents are adults.
2. **Singkat & jelas** — one idea per sentence; the key fact first (who, what, when).
3. **Sebut nama anak** — use the child's name/nickname instead of "siswa".
4. **Beri langkah berikutnya** — every problem message says what to do.
5. **Tenang di situasi sensitif** — no emoji or playful words for absence, blocked cards or rejections.
6. **Hindari jargon** — "check-in", "sync", "token", "error 403" are not shown to users.

**Address rules**
- Address the guardian with `{address}` (default `Ayah/Bunda`; formal alternative `Bapak/Ibu`). Avoid stiff "Anda" and overly casual "kamu".
- Use softeners sparingly: "ya", "yuk", "nih" only in light, positive or neutral moments; never in warnings.
- Emoji: at most one, only for positive arrival-type messages, and **configurable off**.

**Vocabulary**

| Technical / formal | Friendly Indonesian |
|---|---|
| Check-in | Sudah sampai di sekolah |
| Check-out | Sudah pulang |
| Late | Datang sedikit terlambat |
| Absent | Belum tercatat hadir |
| Excused (sick/permission) | Izin (sakit / keperluan) |
| Submit leave request | Ajukan izin |
| Sync / syncing | Memperbarui data |
| Offline | Tidak ada internet |
| Notification | Pemberitahuan |
| Card blocked | Kartu dinonaktifkan |
| Error | Ada kendala |

### 5.7 Copy Deck Samples (reference for translators/reviewers)

| Key | Friendly Indonesian (default) | Formal reference (`Resmi`) | English |
|---|---|---|---|
| `attendance.checked_in` | {child} sudah sampai di sekolah pukul {time}. | {child} telah melakukan absensi masuk pukul {time}. | {child} arrived at school at {time}. |
| `attendance.late` | {child} datang pukul {time}, sedikit lewat dari jam masuk ({cutoff}). | {child} tercatat terlambat pada pukul {time}. | {child} arrived at {time}, a little after start time ({cutoff}). |
| `attendance.checked_out` | {child} sudah pulang dari sekolah pukul {time}. | {child} telah melakukan absensi pulang pukul {time}. | {child} left school at {time}. |
| `attendance.absent` | {child} belum tercatat hadir hari ini. Kalau sedang sakit atau ada keperluan, kabari sekolah lewat Ajukan Izin ya. | {child} tercatat tidak hadir hari ini. Silakan ajukan izin apabila diperlukan. | {child} hasn't been marked present today. If they're sick or away, let the school know with Request Leave. |
| `leave.sent` | Izin sudah terkirim. Kami kabari begitu sekolah menjawab. | Pengajuan izin telah dikirim. Anda akan diberi tahu setelah diproses. | Request sent. We'll let you know when the school replies. |
| `leave.queued` | Izin tersimpan dan akan terkirim otomatis saat internet kembali. | Pengajuan izin akan dikirim otomatis saat koneksi tersedia. | Saved. It will be sent automatically when you're back online. |
| `leave.approved` | Izin {child} untuk {date} sudah disetujui sekolah. | Pengajuan izin {child} untuk {date} telah disetujui. | {child}'s leave for {date} has been approved. |
| `leave.rejected` | Izin {child} untuk {date} belum bisa disetujui. Catatan dari sekolah: {note} | Pengajuan izin {child} untuk {date} ditolak. Catatan: {note} | {child}'s leave for {date} couldn't be approved. School's note: {note} |
| `state.offline` | Sedang tidak ada internet. Ini data terakhir yang tersimpan ({time}). | Perangkat sedang offline. Data terakhir diperbarui {time}. | You're offline. Showing the last saved data ({time}). |
| `state.back_online` | Internet sudah kembali. Data sedang diperbarui… | Koneksi pulih. Memuat data terbaru… | Back online. Updating your data… |
| `error.generic` | Ada kendala sebentar. Coba lagi ya. | Terjadi kesalahan. Silakan coba kembali. | Something went wrong. Please try again. |
| `error.forbidden` | Bagian ini belum bisa dibuka dengan akun ini. | Anda tidak memiliki akses ke halaman ini. | This section isn't available for this account. |
| `empty.history` | Belum ada catatan kehadiran di periode ini. | Tidak ada data kehadiran pada periode ini. | No attendance records for this period yet. |
| `card.report_confirm` | Laporkan kartu {child} hilang? Kartu akan langsung dinonaktifkan sementara supaya tidak disalahgunakan. | Laporkan kartu {child} hilang? Kartu akan dinonaktifkan sementara. | Report {child}'s card as lost? It will be paused right away so it can't be misused. |
| `card.suspended` | Kartu {child} sudah dinonaktifkan sementara. Sekolah akan menghubungi {address} untuk langkah berikutnya. | Kartu {child} dinonaktifkan sementara. Pihak sekolah akan menghubungi Anda. | {child}'s card is paused. The school will contact you about next steps. |
| `push.permission_explainer` | Aktifkan pemberitahuan supaya {address} langsung tahu saat {child} tiba dan pulang. | Aktifkan notifikasi untuk menerima informasi kehadiran. | Turn on notifications to know right away when {child} arrives and leaves. |

*(All Indonesian copy is a proposal and must be reviewed by a native speaker and the school before release.)*

### 5.8 Acceptance Criteria — Feature C
| # | Criterion |
|---|---|
| C-AC-1 | A panel user switches between Indonesian and English from the top bar; the choice persists after logout/login and across devices |
| C-AC-2 | Filament core, Shield screens and all custom pages show the selected language with no raw translation keys visible |
| C-AC-3 | CI fails if a translation key is missing in `id` or `en`, or a value is empty |
| C-AC-4 | Exports/PDF show localized headings, status labels and dates according to the chosen locale |
| C-AC-5 | Parent app strings pass the Voice & Tone checklist (no jargon, child named, next step offered, no emoji on sensitive messages) in a review of 100% of strings |
| C-AC-6 | Changing language in the app changes the language of subsequent push notifications within one sync/preferences round trip |
| C-AC-7 | `{address}` and `{child}` tokens render correctly (nickname fallback, address fallback to first name) in app and push |
| C-AC-8 | Offline/online/error/empty/permission states are friendly and contain no status codes or stack traces |
| C-AC-9 | At 130% text size no label or button is clipped on target devices |

---

## 6. Cross-Feature Requirements

### 6.1 Combined Permission Catalogue (new/changed)

| Permission | Type | Used by |
|---|---|---|
| Shield-generated `view/create/update/delete/...` per resource & page | Shield | Filament resources, pages, widgets |
| `user.assign_roles`, `role.manage_system` | Custom (panel) | Role and user administration |
| `identifier.assign`, `identifier.replace`, `identifier.block`, `identifier.reinstate`, `identifier.retire` | Custom (panel) | Card actions |
| `identifier.rapid_enrol`, `identifier.import`, `identifier.lookup_owner` | Custom (panel) | Bulk/sensitive card tools |
| `api.me.view`, `api.me.preferences.update` | Custom (API) | `/me`, language/address |
| `api.parent.children.view`, `api.parent.leave.create`, `api.parent.cards.view`, `api.parent.cards.report` | Custom (API) | Parent app |
| `api.teacher.rollcall.view`, `api.teacher.rollcall.record` | Custom (API) | Teacher roll call |
| `api.staff.self.view` | Custom (API) | Staff self-view |
| `api.operator.manual_mark`, `api.operator.register_card` | Custom (API, operator token) | Kiosk restricted actions |

### 6.2 Audit Events (new)
`role.created|updated|deleted`, `permission.granted|revoked`, `user.role_assigned|removed`, `user.suspended|reactivated`, `authz.denied (sensitive)`, `card.assigned|replaced|suspended|blocked|reinstated|retired`, `card.lookup`, `card.import`.

### 6.3 Notifications (new/changed)
| Event | Recipient | Channel | Notes |
|---|---|---|---|
| Card reported lost by guardian | School staff with `identifier.block` | Filament notification (+ web push P2) | Includes child, time |
| Card replaced/blocked/reinstated | Guardian (if enabled) | FCM | Friendly copy, no card numbers |
| Unknown cards threshold (e.g., 20 unknown scans/day) | Attendance admin | Filament | Detects unregistered batch |
| Role/permission change affecting a user | That user | In-panel notice | Optional |

### 6.4 Non-Functional Requirements
| Area | Requirement |
|---|---|
| **Security** | Deny-by-default; permission checks server-side only; tokens revoked on suspension; sensitive actions rate-limited and audited; no plaintext UIDs or card numbers in logs or analytics; CSP/headers unchanged |
| **Privacy** | Guardian sees only their child's card status; owner lookup is permissioned; retention of status history follows school retention policy |
| **Performance** | Permission lookups cached per request/role; role change reflected next request; card registration round trip < 1 s p95 (online); kiosk card-status delta applied within sync interval |
| **Reliability** | Replacement and assignment are transactional and idempotent (client request IDs for kiosk/app) |
| **Accessibility** | Panel and app text scales to 130%; non-color status cues; language switch operable by keyboard |
| **Compatibility** | Offline kiosk continues to operate with last-synced card status; Parent app works offline with cached card/locale data |
| **Testing** | Existing 110 tests stay green; add feature tests per permission, route-audit test, isolation tests for roles/cards, translation completeness test |

---

## 7. Migration & Rollout

| Step | Description |
|---|---|
| M1 | Backup; deploy Shield + Spatie teams (if chosen) behind a feature flag in staging |
| M2 | Run `permissions:sync` and Shield generate; run `roles:migrate --dry-run`; review diff with a school admin |
| M3 | Apply role migration per school; verify with a role-by-role smoke test checklist; keep rollback script |
| M4 | Enable API permission middleware in **log-only mode** (log would-be denials) for a pilot week, then enforce |
| M5 | Release card features (panel first, then kiosk, then parent app) |
| M6 | Release language switch (panel), then friendly app copy and push templates; announce changes to parents inside the app |
| M7 | Post-release review: denial logs, card replacement stats, copy feedback |

---

## 8. Phasing (High-Level)

| Milestone | Scope | Exit check |
|---|---|---|
| **F0 – Spikes** (≈1 week) | Shield + Filament 4 + Spatie teams compatibility; Language Switch compatibility; custom permissions inside Shield UI; card status-history/as-of design | ADR-13 (role tenancy), ADR-14 (card status model) |
| **F1 – Access** | ACC-1…14, 20…27, 29, 30; role migration; route audit test | A-AC-1…10 |
| **F2 – Cards (panel + kiosk core)** | CRD-1…6, 8, 13, 15, 20, 22, 23, 24; unique constraints; status history | B-AC-1…5, 7, 10, 11 |
| **F3 – Language** | LNG-1…7, 20…22, 25, 26, copy deck, voice review | C-AC-1…3, 5…8 |
| **F4 – Cards extended + app** | CRD-7, 9…12, 21, 30…34; guardian report-lost; reports | B-AC-6, 8, 9 |
| **F5 – Polish** | LNG-8, 9, 23, 24, 27…30; ACC-15, 16; CRD-14, 25 | C-AC-4, 7, 9 |

*(Detailed atomic tasks can be generated from this PRD in the same format as the existing task files.)*

---

## 9. Risks & Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Shield does not cleanly support Spatie teams/multi-school | Wrong role scoping or blocked adoption | Phase F0 spike; fallback option A2; ADR-13 |
| Guard mismatch (Shield uses `web`, API uses Sanctum) causes silent permission denials | Broken API access | Pin guard on `User`; tests per permission through Sanctum auth |
| Role migration changes someone's effective access | Staff locked out or over-privileged | Dry-run diff, per-school smoke tests, rollback script, log-only enforcement week |
| Super admin bypass leaks across schools | Data exposure | Bypass permission checks only; keep `SchoolScope`; isolation tests |
| Permission sprawl / unclear names | Admin confusion | Sectioned role form, translated display names, naming convention, registry enum |
| Blocked card still works on an offline kiosk | Misuse until sync | Short sync interval, realtime invalidation, as-of flagging (CRD-R8), manual lookup as fallback |
| Parent reports lost card by mistake → child can't enter | Gate friction | Suspension (reversible by staff), friendly manual-entry guidance, fast staff notification |
| Card owner lookup misuse | Privacy breach | Permission + rate limit + audit + masked results |
| Plaintext UIDs leak via imports/logs | Security incident | Delete uploaded files after processing, scrub logs/error context, code review checklist |
| Friendly copy feels unprofessional or inconsistent | Parent trust | Voice guide, native-speaker review, school sign-off, optional formal tone (P2), emoji toggle |
| Translation drift as features grow | Missing/mixed languages | CI completeness test, copy deck ownership, key naming conventions |

---

## 10. Open Questions

1. Spatie **teams mode vs. global roles** — confirm after F0 spike. Do teachers or staff ever work in **more than one school** with different roles?
2. May **school admins edit system roles' permissions**, or only create custom roles? (Current proposal: edit allowed, with reset-to-default.)
3. Who may **register cards**: only admins/TU, or also gate operators and teachers? Is kiosk registration needed in the first release?
4. Do we need **offline card registration** at the kiosk, or is "capture as unassigned, link later" enough?
5. Should **guardians be notified** on every card status change, or only blocks/replacements?
6. Is `Ayah/Bunda` the right default address, or should the school choose its default (`Bapak/Ibu`)? Should address be asked at onboarding or set by the school?
7. Is the **tone toggle (Santai/Resmi)** required, or is a single friendly tone acceptable for launch?
8. Any need for **regional languages** (e.g., Javanese) in the near future? If so, the key structure should reserve locale codes now.
9. Should panel users be able to **switch language without logging in** (login page) and should that choice carry over to the account after login?
10. Retention for `identifier_status_history` and card lookup audit logs?

---

## 11. Glossary

| Term | Meaning |
|---|---|
| **Shield** | `bezhansalleh/filament-shield`, role/permission management for Filament resources, pages and widgets |
| **Spatie Permission** | `spatie/laravel-permission`, roles/permissions engine (optionally with *teams* for per-school scoping) |
| **Teams mode** | Spatie feature that scopes roles/permissions to a team identifier (here: `school_id`) |
| **Data scope** | Restriction of *which records* a permission applies to (own classes, linked children, self) |
| **Operator token** | Short-lived token issued after kiosk operator PIN verification, carrying limited abilities |
| **Reader profile** | Per-school settings that normalize a reader's raw output into a canonical UID |
| **Unassigned card** | A registered or captured card hash not linked to any person yet |
| **As-of evaluation** | Judging a scan against the card status that was valid at the scan's timestamp |
| **Language Switch** | `bezhansalleh/filament-language-switch`, locale picker for Filament panels |
| **Friendly Indonesian** | The warm, plain-spoken Indonesian voice defined in §5.6 for the parent app and push notifications |
