# F0 — Spikes (~1 week)

Close compatibility unknowns on **Laravel 13 / Filament 5**. Output: short notes + ADR-13, ADR-14. No tests.

## Access

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F0-01 | Scratch branch: install Shield on Filament 5, run generate, confirm panel boots | ACC-1 | — | S | — |
| F0-02 | Spike Spatie teams mode (`team_id = school_id`) + Shield role CRUD scoped to current school; note gaps | ACC-2 | F0-01 | M | — |
| F0-03 | Spike Shield custom permissions showing in role form ("API & Custom") | ACC-22 | F0-01 | S | — |
| F0-04 | Spike Sanctum-authenticated user resolving Spatie permissions with pinned guard | ACC-23 | F0-01 | S | — |

## Language & cards

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F0-05 | Install Language Switch on Filament 5; confirm locale persistence hook and login-page behavior | LNG-1,2 | — | S | — |
| F0-06 | Confirm NativePHP app can switch Laravel locale at runtime and send `Accept-Language` | LNG-22 | — | S | — |
| F0-07 | Write ADR-13 (role tenancy: teams vs global+pivot) and ADR-14 (card status model + as-of evaluation) | §3.3, CRD-R8 | F0-02..04 | S | — |

---

[Index](README.md) · [f1-access.md](f1-access.md) →
