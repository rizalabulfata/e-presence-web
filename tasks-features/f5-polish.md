# F5 — Polish & Optional

P1/P2 items. Pick as capacity allows; none block release of F1–F4.

## Language

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F5-01 | Guardian address preference (`Ayah/Bunda/Bapak/Ibu/name`) at onboarding + profile; `{address}` token in app + push | LNG-23 | F3-26,F3-28 | M | — |
| F5-02 | `persons.nickname` field in admin; use in app + push with first-name fallback | LNG-24 | F3-28 | S | — |
| F5-03 | Indonesian pluralization/date-phrase helpers; replace awkward strings | LNG-27 | F3-25 | S | — |
| F5-04 | Localized exports/PDF (headings, statuses, dates) with locale override in export dialog | LNG-9 | F3-05 | M | — |
| F5-05 | Localized emails/DB notifications for panel users | LNG-8 | F3-02 | S | — |
| F5-06 | Emoji on/off setting for arrival messages | §5.6 | F3-28 | XS | — |
| F5-07 | Tone toggle `Santai`/`Resmi` via alternate copy set (school setting) | LNG-28 | F3-25 | M | — |
| F5-08 | Text-size 130% pass on app screens; fix clipping | LNG-29 | F3-25 | S | — |

## Cards & access

| ID | Task | Refs | Deps | Est | Test |
|---|---|---|---|---|---|
| F5-10 | Guardian notification on card replaced/blocked/reinstated (school toggle) | CRD-14 | F2-04,F3-28 | M | — |
| F5-11 | Unknown-card threshold alert to attendance admin | §6.3 | F2-17 | S | — |
| F5-12 | Offline card-registration queue with conflict handling | CRD-25 | F4-11 | L | — |
| F5-13 | "View as role" read-only permission matrix | ACC-15 | F1-20 | M | — |
| F5-14 | MFA for admin roles (Filament 5 built-in if available) | ACC-16 | F1-15 | S | — |

---

← [f4-cards-extended-app.md](f4-cards-extended-app.md) · [Index](README.md)
