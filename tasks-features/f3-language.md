# F3 — Language (Panel + Friendly Indonesian App)

Exit: C-AC-1…3, 5…8. Copy source: PRD §5.6–5.7. Indonesian copy needs native-speaker review.

## Panel

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F3-01 | Install/configure Language Switch (`id`,`en`) in top bar + login page | LNG-1 | F0-05 | S | — |
| F3-02 | Migration `users.locale`; `SetLocale` middleware (user → school default → `id`) incl. Carbon locale | LNG-2,5,7 | F3-01 | S | — |
| F3-03 | Persist language switch to `users.locale`; guest session choice carries over after login | LNG-2 | F3-02 | S | — |
| F3-04 | Make status/type enums translatable (labels) and use everywhere | LNG-3 | F3-02 | S | — |
| F3-05 | Translate master-data resources (students, staff, guardians, classes, calendar, schedules) | LNG-3 | F3-02 | M | — |
| F3-06 | Translate attendance, leave, devices, reports resources | LNG-3 | F3-02 | M | — |
| F3-07 | Translate dashboard widgets, settings page, notifications | LNG-3 | F3-02 | M | — |
| F3-08 | Translate users/roles (Shield display names) and card screens | LNG-3,4 | F1-20,F2-10 | M | — |
| F3-09 | Translation completeness test: every key in `id` and `en`, no empty values | LNG-6 | F3-05..08 | S | 🧪 lang: key parity id/en |

## Mobile & push

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F3-20 | Add `docs/copy-deck.md` (voice guide + sample strings from PRD §5.6–5.7) to the mobile repo | LNG-30 | — | XS | — |
| F3-21 | Friendly `id` strings: dashboard/today + history screens | LNG-20 | F3-20 | M | — |
| F3-22 | Friendly `id` strings: leave request flow + status/decision texts | LNG-20 | F3-20 | M | — |
| F3-23 | Friendly `id` strings: login/onboarding/profile/permission explainer | LNG-20 | F3-20 | S | — |
| F3-24 | Friendly offline/online/error/empty/forbidden states (no codes or stack traces) | LNG-26 | F3-20 | M | — |
| F3-25 | English strings matching the same tone | LNG-21 | F3-21..24 | M | — |
| F3-26 | Profile language selector; save locally + `PUT /me/preferences`; send `Accept-Language` | LNG-22 | F1-35,F0-06 | M | — |
| F3-27 | Server: localize API messages by user locale / header | LNG-22 | F3-02 | S | — |
| F3-28 | Push templates (check-in, late, check-out, absent, leave decisions) in friendly `id` + `en`, chosen by guardian locale | LNG-25 | F3-27 | M | — |
| F3-29 | Manual review pass of all app + push strings against the voice checklist; fix | C-AC-5 | F3-25,F3-28 | S | — |
| F3-30 | **Gate:** run existing full test suite once | — | all F3 | S | existing suite |

---

← [f2-cards-core.md](f2-cards-core.md) · [Index](README.md) · [f4-cards-extended-app.md](f4-cards-extended-app.md) →
