# F4 — Cards Extended + Parent App

Exit: B-AC-6, 8, 9. Depends on F1 (operator token, permissions) and F2 (`CardService`).

## Admin tools

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F4-01 | Batch intake: `card_batches`, scan many blank cards into stock (`unassigned`) with batch name | CRD-7 | F2-04 | M | — |
| F4-02 | CSV/XLSX import: preview, row errors, hash on server, delete uploaded file after processing | CRD-9 | F2-04,F2-05 | L | — |
| F4-03 | Card owner lookup page (permission, rate limit, audit, masked result) | CRD-10,R10 | F2-04 | M | — |
| F4-04 | Bulk block/retire action with reason + confirmation | CRD-11 | F2-04 | S | — |
| F4-05 | Cards report page (no-card list, issued per period, replacements, unknown scans, blocked attempts) + export | CRD-12 | F2-10 | L | — |
| F4-06 | Auto-retire job when person becomes graduated/resigned, honoring grace days setting | CRD-R6 | F2-04 | M | — |

## Kiosk registration

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F4-10 | API: `GET /scanner/registration/candidates?q=` and `POST /scanner/registration/assign` (device + operator token, `api.operator.register_card`, idempotent) | CRD-21 | F1-33,F2-04 | M | — |
| F4-11 | Kiosk registration mode UI: PIN → search person → tap card → confirm; online-only message when offline | CRD-21,22 | F4-10 | M | — |

## Parent app

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F4-20 | API: `GET /parent/children/{id}/cards` (status, issue date, label only) | CRD-30 | F2-04,F1-31 | S | — |
| F4-21 | API: `POST /parent/children/{id}/cards/report-lost` — idempotent, suspends card, writes `card_reports`; guardian cannot reinstate | CRD-31,32 | F2-04,F4-20 | M | 🧪 report-lost: idempotent retry; guardian reinstate forbidden |
| F4-22 | Filament: card reports resource/notification for staff with resolve + reinstate | CRD-31 | F4-21 | M | — |
| F4-23 | App: card status section on child detail (cached offline) | CRD-30 | F4-20 | S | — |
| F4-24 | App: report-lost flow with confirm, offline queue (`client_request_id`), next-steps explainer | CRD-31,33,34 | F4-21,F4-23 | M | — |
| F4-30 | **Gate:** run existing full test suite once | — | all F4 | S | existing suite |

---

← [f3-language.md](f3-language.md) · [Index](README.md) · [f5-polish.md](f5-polish.md) →
