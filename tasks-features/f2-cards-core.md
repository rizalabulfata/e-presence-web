# F2 — Card Registration (Panel + Kiosk Core)

Exit: B-AC-1…5, 7, 10, 11. All card mutations go through one `CardService`.

## Data & domain

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F2-01 | Migration: extend `identifiers` (card_number, status enum, nullable person_id, assigned_*, registration_channel, status_*, batch_id); backfill existing statuses | §4.8 | F0-07 | M | — |
| F2-02 | Partial unique indexes: (school, hash) for non-retired statuses; (person, type) where active | CRD-R1,R2 | F2-01 | S | — |
| F2-03 | `identifier_status_history` table/model | CRD-R9 | F2-01 | S | — |
| F2-04 | `CardService`: assign, replace (atomic), suspend, block, reinstate, retire — writes history, `sync_changes`, `SnapshotInvalidated`, audit | CRD-R3,R9 | F2-02,F2-03,F1-04 | L | 🧪 card-rules: dup active rejected; replace leaves 1 active; history rows |
| F2-05 | Reader profile in school settings; single normalizer+hash path shared by panel/kiosk/import | CRD-R5,13 | F2-01 | S | — |
| F2-06 | Permissions `identifier.*` in registry/seed; `IdentifierPolicy` | §6.1 | F1-05 | S | — |
| F2-07 | As-of status evaluation in `EventIngestService`; flag `used_after_block_sync` | CRD-R8 | F2-03 | M | 🧪 as-of: offline scan before block flagged, not rejected |
| F2-08 | New reject reasons: `card_suspended`, `card_blocked`, `card_inactive`, `card_unassigned` | §4.2 | F2-07 | S | — |
| F2-09 | Scanner sync payload: card status changes + tombstones; kiosk treats non-active as rejected | CRD-24 | F2-04 | M | — |

## Admin panel

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F2-10 | Cards relation manager on Student + Staff/Teacher (list, status, issue date, label) | CRD-1 | F2-04 | M | — |
| F2-11 | Assign action using scan-input component; clear duplicate message (owner hidden without `identifier.lookup_owner`) | CRD-2,R2 | F2-10 | M | — |
| F2-12 | Replace action: reason → scan new → confirm summary | CRD-5 | F2-10 | M | — |
| F2-13 | Suspend / Block / Reinstate / Retire actions with reason | CRD-1 | F2-10 | S | — |
| F2-14 | `card_number` field + searchable column | CRD-4 | F2-01 | XS | — |
| F2-15 | Card-status badge + filter on Student/Staff tables | CRD-15 | F2-01 | S | — |
| F2-16 | Rapid enrolment page: class/group picker, persons without card, scan auto-assigns + advances, progress, inline errors | CRD-6 | F2-04 | L | — |
| F2-17 | Unassigned cards queue: unknown-scan events grouped by hash; assign / ignore actions | CRD-8 | F2-04 | M | — |
| F2-18 | Reader profile settings UI with test field (shows normalized result, not saved) | CRD-13 | F2-05 | S | — |

## Kiosk

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F2-20 | Kiosk feedback for unregistered / suspended / blocked cards with manual-lookup hint (translation keys) | CRD-20,23 | F2-08 | S | — |
| F2-21 | Offline behavior: unknown card kept as `unassigned` capture; message that registration needs internet | CRD-22 | F2-20 | S | — |
| F2-22 | Apply card status deltas in IndexedDB; show "last card update" in settings | CRD-24 | F2-09 | S | — |
| F2-30 | **Gate:** run existing full test suite once; fix regressions | — | all F2 | S | existing suite |

---

← [f1-access.md](f1-access.md) · [Index](README.md) · [f3-language.md](f3-language.md) →
