# Feature Tasks — Access, Cards, Language

Source: `PRD-feature-access-card-language.md` · Stack: **Laravel 13 + Filament 5** · Task format: `ID | Task | Refs | Deps | Est | Test`

## Rules for the implementing agent (token-saving)
1. Work **one task at a time**; read only the PRD sections named in **Refs** (e.g., `CRD-R8` = §4.3, `ACC-24` = §3.6).
2. **Do not write tests** unless the Test column has 🧪. No tests for CRUD, forms, UI, translations strings, or simple actions.
3. For a 🧪 task write **one small test file** covering only what is listed; run it with `--filter`, not the full suite.
4. Run the **full existing suite only at the `Gate` task** of each milestone.
5. Reuse existing services (`HashRfidUidService`, `CurrentSchool`, `SchoolScope`, sync/ingest pipeline); never store or log raw UIDs.
6. Est: XS ≤2h · S ≤4h · M ≤1d · L ≤2d. Split anything bigger.

## Files
| Milestone | File | Tasks | 🧪 tests |
|---|---|---|---|
| F0 — Spikes (~1 week) | [f0-spikes.md](f0-spikes.md) | 7 | 0 |
| F1 — User & Role Access | [f1-access.md](f1-access.md) | 32 | 7 |
| F2 — Card Registration (Panel + Kiosk Core) | [f2-cards-core.md](f2-cards-core.md) | 22 | 2 |
| F3 — Language (Panel + Friendly Indonesian App) | [f3-language.md](f3-language.md) | 20 | 1 |
| F4 — Cards Extended + Parent App | [f4-cards-extended-app.md](f4-cards-extended-app.md) | 14 | 1 |
| F5 — Polish & Optional | [f5-polish.md](f5-polish.md) | 13 | 0 |
| **Total** | | **108** | **11** |

## Suggested order
`F0 → F1 → (F2 ∥ F3) → F4 → F5`. F2 needs F1's permission registry; F3 panel work can run in parallel with F2.

## The only tests to write
| Name | Verifies |
|---|---|
| permsync | `permissions:sync` is idempotent |
| migrate | `roles:migrate` keeps effective access |
| scope | Teacher sees only own classes |
| escalation | Privilege-escalation cases rejected |
| suspend | Suspended user's tokens stop working |
| route-audit | No unguarded `/api/v1` route |
| iso | Roles isolated between schools |
| card-rules | One active owner/card, atomic replace, history |
| as-of | Offline scan before block flagged, not rejected |
| report-lost | Idempotent guardian report; no guardian reinstate |
| lang | `id`/`en` key parity |
