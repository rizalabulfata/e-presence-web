# F0 Spike Findings & Architecture Decision Records (ADR-13 & ADR-14)

| Metadata | Value |
|---|---|
| **Feature Addendum** | Access Control, Card Registration & Language |
| **Milestone** | F0 — Spikes & Feasibility |
| **Target Stack** | Laravel 13 (`v13.38.0`), Filament 5 (`v5.10.3`), PHP 8.4 |
| **Packages Spiked** | `bezhansalleh/filament-shield` (`v4.3.1`), `spatie/laravel-permission` (`v8.3.2`), `bezhansalleh/filament-language-switch` (`v5.0.0`) |
| **Date** | 2026-10-22 |

---

## 1. Spike Results (F0-01 .. F0-06)

### F0-01: Shield Installation on Filament 5
- **Package:** `bezhansalleh/filament-shield: ^4.3.1` (requires `filament/filament: ^4.0|^5.0`, `illuminate/support: ^11.28|^12.0|^13.0`, `spatie/laravel-permission: ^6.0|^7.0|^8.0`).
- **Generation:** Successfully executed `php artisan shield:generate --panel=admin --all`.
- **Entities Processed:** 14 entities (Resources, Pages, Widgets), generating 157 permissions and 7 policies.
- **Panel Boot:** Verified `GET /admin/login` (HTTP 200) and authenticated `GET /admin` (HTTP 200).
- **Outcome:** Clean boot and full compatibility with Filament 5 and Laravel 13.

### F0-02: Spatie Teams Mode (`team_id = school_id`) & Shield Scoping Gaps
- **Mechanism:**
  - `config/permission.php`: `'teams' => true`, `'column_names.team_foreign_key' => 'school_id'` (or `team_id`).
  - Spatie migrations add `school_id` foreign key and unique compound indexes to `roles`, `model_has_roles`, and `model_has_permissions`.
- **Gaps Identified & Solutions:**
  1. **Filament Multi-Tenancy Mismatch:** Shield's built-in `RoleResource` checks `Filament::getTenant()?->id`. Since SchoolAbsen uses custom row-level multi-tenancy (`CurrentSchool` + `SchoolScope`) rather than Filament's built-in `->tenant()` binding, `Filament::getTenant()` evaluates to `null`.
  2. **Resolution:** Publish Shield's `RoleResource` (`php artisan shield:publish`) or register a scoped resource that queries `app(CurrentSchool::class)->id()`. When saving or validating unique role names, bind `school_id = app(CurrentSchool::class)->id()`.
  3. **Super-Admin Scoping:** Platform `super_admin` holds `school_id = null`, making it global across all schools without needing per-school role duplication.

### F0-03: Shield Custom Permissions in Role Form ("API & Custom")
- **Mechanism:**
  - In `config/filament-shield.php`, enable `'shield_resource.tabs.custom_permissions' => true`.
  - Populate `'custom_permissions' => [...]` with `ApiPermission` backed enum values (e.g. `api.parent.leave.create`, `identifier.block`, etc.).
- **Outcome:** Shield automatically renders a dedicated "Custom Permissions" tab with toggle switches in the Role creation and editing forms.

### F0-04: Sanctum Authenticated User Single Guard Strategy
- **Mechanism:**
  - Spatie Permission resolves the active guard using `Guard::getNames($model)`.
  - By pinning `protected string $guard_name = 'web';` on `App\Models\User`, both web session requests and Sanctum bearer token API requests (`auth('sanctum')`) resolve against `guard_name = 'web'`.
- **Outcome:** Prevents `PermissionDoesNotExist: There is no permission named ... for guard sanctum`. All roles and permissions are unified under a single guard.

### F0-05: Filament Language Switch on Filament 5
- **Package:** `bezhansalleh/filament-language-switch: ^5.0.0` (requires `filament/filament: ^4.0|^5.0`).
- **Configuration:**
  - `LanguageSwitch::configureUsing()` configures supported locales `['id', 'en']`.
  - `userPreferredLocale(fn () => auth()->user()?->locale)` persists user choice.
  - `outsidePanelRoutes(['filament.admin.auth.login'])` enables switching on the login page prior to authentication.

### F0-06: NativePHP Mobile App Runtime Locale & Header
- **Mechanism:**
  - NativePHP Mobile application can invoke `app()->setLocale($locale)` dynamically.
  - `SchoolApiClient` injects the `Accept-Language: {locale}` header into all HTTP requests sent to the backend API (`/api/v1/*`), enabling the backend to localize API error and validation messages.

---

## 2. Architecture Decision Records (ADR-13 & ADR-14) (F0-07)

### ADR-13: Role Tenancy Model (Spatie Teams Mode vs Global Roles)
- **Status:** Accepted
- **Context:**
  SchoolAbsen hosts multiple independent schools. A staff member or guardian may belong to more than one school with differing privileges (e.g., Teacher at School A, Parent at School B). School administrators must be able to customize role permissions within their own school without affecting other schools or platform-wide policies.
- **Decision:**
  Adopt **Spatie Teams Mode** with `team_foreign_key = 'school_id'`:
  1. `config/permission.php` sets `'teams' => true` and `'team_foreign_key' => 'school_id'`.
  2. Each school provisions its own set of school-level roles (`school_admin`, `attendance_admin`, `homeroom_teacher`, `subject_teacher`, `staff`, `guardian`, `gate_operator`) with `school_id = CurrentSchool::id()`.
  3. The platform `super_admin` role holds `school_id = null`, designating it as a platform-wide global role.
  4. Team context is automatically registered per request via `setPermissionsTeamId(app(CurrentSchool::class)->id())` in `SetCurrentSchoolFromUser` and API auth middleware.
- **Consequences:**
  - Guarantees complete role isolation across schools.
  - Allows school-specific role permission customization.
  - Requires explicit `setPermissionsTeamId()` initialization in queue jobs and artisan commands touching tenant permissions.

---

### ADR-14: Card Lifecycle Status Model & As-Of Ingest Evaluation
- **Status:** Accepted
- **Context:**
  RFID cards represent physical bearer credentials. Cards can be active, misplaced (temporarily suspended), stolen/lost (blocked), replaced by a new card, or retired upon student graduation. Scanner kiosks operate offline and sync attendance batches asynchronously.
- **Decision:**
  1. **Status Enum Lifecycle:**
     ```
     [ unassigned / blank ]
               │
               ▼
           [ active ] ──────────┐
          /    │    \           │
         /     │     \          │
        ▼      ▼      ▼         ▼
     [susp] [block] [repl]  [retired]
        │
        ▼ (reinstate)
     [active]
     ```
     - `active`: Card is authorized for gate entry.
     - `suspended`: Temporarily disabled (e.g., reported lost by parent via mobile app); reversible by administrative staff.
     - `blocked`: Permanently revoked due to confirmed loss or theft.
     - `replaced`: Inactivated because a replacement card was issued to the same person.
     - `retired`: Inactivated due to student graduation or staff resignation.
     - `unassigned`: Blank card in inventory or tapped at gate prior to assignment.
  2. **Audit History Table:**
     Every transition is recorded in `identifier_status_history` (`identifier_id`, `school_id`, `from_status`, `to_status`, `actor_id`, `channel`, `reason`, `created_at`).
  3. **As-Of Status Evaluation on Kiosk Batch Ingest:**
     - When an offline batch sync arrives at `POST /api/v1/scanner/ingest`, the server compares the event's `scanned_at` timestamp with the card's `identifier_status_history`.
     - If the card was blocked at 10:00 AM on the server, but the offline scan occurred at 07:15 AM (before the block), the attendance record is accepted as valid.
     - If the scan occurred after the block (e.g., on a kiosk that had not yet synced the block list), the scan is ingested but flagged with `used_after_block_sync`, alerting administrators of potential fraud without blocking normal gate queues.
- **Consequences:**
  - Clear, auditable lifecycle for all physical cards.
  - Resilient offline operation that avoids false attendance rejections for legitimate morning scans prior to a lost-card report.
