# F1 — User & Role Access

Exit: A-AC-1…10. Shield for panel, Spatie custom permissions for API.

## Foundation

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F1-01 | Install Shield in main project; publish config; set `super_admin` role name; generate permissions for existing resources/pages/widgets | ACC-1 | F0-07 | S | — |
| F1-02 | Apply ADR-13 strategy: Spatie teams migration/config, team-context middleware (web+api), job middleware, console commands | ACC-2,11 | F1-01 | M | — |
| F1-03 | Pin permission guard on `User` (single guard for web + Sanctum) | ACC-23 | F1-01 | XS | — |
| F1-04 | `ApiPermission` backed enum with full catalogue (PRD §6.1) incl. `identifier.*`, `api.*` | ACC-20 | F1-01 | S | — |
| F1-05 | `permissions:sync` command: create missing, report orphans, never delete in-use; call from `school:provision` | ACC-21 | F1-04 | M | 🧪 permsync: run twice = no changes |
| F1-06 | Expose custom permissions in Shield role form under "API & Custom" with translated labels | ACC-22 | F1-05 | S | — |
| F1-07 | Roles: add `is_system`, `description`; `RoleCatalogue` seeder for 8 default roles + default matrix (§3.7) | §3.4 | F1-02,F1-05 | M | — |
| F1-08 | Hook seeder into `school:provision`; one-off job to seed existing schools | ACC-3 | F1-07 | S | — |
| F1-09 | `roles:migrate` (`--dry-run`/`--apply`): map existing roles→new catalogue, print per-user diff | ACC-4 | F1-08 | M | 🧪 migrate: dry-run diff matches expected; effective access preserved |
| F1-10 | Super-admin `Gate::before` bypasses permission checks only; confirm `SchoolScope` still applies | ACC-5 | F1-01 | S | — |

## Data scope & panel

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F1-11 | `DataScope` service: resolve scope (all / own classes / own sessions / self) for current user | §3.2 | F1-07 | M | — |
| F1-12 | Apply `DataScope` to attendance, leave, class, report queries for homeroom/subject teachers | ACC-6 | F1-11 | M | 🧪 scope: homeroom teacher sees only own classes |
| F1-13 | Restrict Shield Role resource to current school; global templates read-only for super admin | ACC-2 | F1-02 | S | — |
| F1-14 | Escalation guards: cannot grant unheld permission, cannot assign `super_admin`, cannot remove last `school_admin` | ACC-9 | F1-13 | M | 🧪 escalation: each forbidden case rejected |
| F1-15 | `UserResource`: name, email, phone, locale, status, roles, linked person, last login; invite + reset-password actions | ACC-7 | F1-13 | M | — |
| F1-16 | Suspend/reactivate action: revoke Sanctum tokens + invalidate sessions | ACC-10 | F1-15 | S | 🧪 suspend: tokens rejected after suspend |
| F1-17 | `canAccessPanel`: require at least one panel-eligible role (guardian/staff-only excluded) | §3.4 | F1-07 | XS | — |
| F1-18 | Audit log entries for role/permission/assignment/user-status changes | ACC-12 | F1-15 | M | — |
| F1-19 | Create-user-from-staff/teacher action (pre-fill, default role) | ACC-8 | F1-15 | S | — |
| F1-20 | Role form sections + search; "Reset to default" with diff for system roles | ACC-13,14 | F1-07 | M | — |

## API permissions

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F1-30 | Permission middleware alias/helper + standard `403 permission_denied` JSON (localized, `required` only when authenticated) | ACC-24,26 | F1-04 | S | — |
| F1-31 | Apply permissions + scope checks to parent API routes | ACC-24,30 | F1-30 | S | — |
| F1-32 | Apply permissions to teacher roll-call / staff self-view routes (those that exist) | ACC-24 | F1-30 | S | — |
| F1-33 | Operator token: issue after PIN verify; abilities = operator permissions ∩ kiosk-allowed set; short TTL | ACC-25 | F1-30 | M | — |
| F1-34 | Require operator token + `api.operator.*` on manual-mark (and future registration) endpoints | ACC-25 | F1-33 | S | — |
| F1-35 | `GET /api/v1/me` (user, roles, capabilities, person/guardian, school, locale) + `PUT /api/v1/me/preferences` | ACC-27 | F1-30 | S | — |
| F1-36 | Route audit: every `/api/v1` route (except public auth) has permission middleware or Sanctum ability | ACC-24 | F1-31..34 | S | 🧪 route-audit: fails on unguarded route |
| F1-37 | Enforcement flag: `log_only` mode logs would-be denials; env switch to enforce | §7 M4 | F1-30 | S | — |
| F1-38 | Isolation: roles/permissions of school A invisible and ineffective in school B; super admin stays scoped | A-AC-4,5 | F1-02,F1-10 | S | 🧪 iso: two-school role isolation |
| F1-39 | Parent app: read capabilities from `/me`, hide actions, refetch on `permission_denied` | ACC-28 | F1-35 | M | — |
| F1-40 | Admin docs: role matrix + permission catalogue (short README) | — | F1-07 | XS | — |
| F1-41 | **Gate:** run existing full test suite once; fix regressions | A-AC-9 | all F1 | M | existing suite |

---

← [f0-spikes.md](f0-spikes.md) · [Index](README.md) · [f2-cards-core.md](f2-cards-core.md) →
