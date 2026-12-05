# SchoolAbsen (`school-epresence`) — Project Guidelines

## Overview
Multi-tenant school attendance web admin panel (**SchoolAbsen**, PHP 8.4, Laravel 13.38, Filament 5.10) with a `/api/v1` REST API, an Inertia/React Gate Kiosk PWA (`/scan`), and a Classroom Subject Scanner (`/scan/{code}`). Used by platform `super_admin`, `foundation`, `school_admin`, `staff` (TU), `homeroom_teacher`, kiosk operators, and (via API) `guardian` mobile users.

## Panel Setup
- **Provider**: `App\Providers\Filament\AdminPanelProvider` (`id: admin`, `path: /admin`, default panel).
- **Auth Guard**: `web` (`App\Models\User`), custom `App\Filament\Pages\Auth\Login` with `LoginAppearanceResolver`.
- **Key Plugins**: `bezhansalleh/filament-shield` v4.3 (Spatie Permission v8.3 Teams mode keyed on `school_id`), `bezhansalleh/filament-language-switch` v5.0 (`id`/`en`), `->databaseNotifications()`, `->profile()`.
- **Tenancy**: `CurrentSchool` + `SetCurrentSchoolFromUser` middleware + `BelongsToSchool` / `SchoolScope`.
- **Widgets**: Built-in `AccountWidget` only (no custom widgets in `app/Filament/Widgets/`).

## Folder Conventions
- `app/Domain/{Academic,Attendance,Audit,Authorization,Biometrics,Card,Communication,Device,LoginAppearance,Notification,Roster,Shared,Sync,Tenancy}/` — domain `Models`, `Services`, `Policies`, `Enums`, `Events`, `Jobs`, `Listeners`, `Contracts`, `DTOs`, `Exceptions`, `Concerns`, `Scopes`, `Middleware`, `Helpers`, `Support`.
- `app/Filament/Resources/<Plural>/{Pages,Schemas,Tables,RelationManagers,Components}` — 16 resources (no `Clusters/` or `Widgets/`).
- `app/Filament/{Pages,RelationManagers,Concerns}` — 14 standalone pages, shared `CardsRelationManager`, `HasBackNavigation`.
- `app/Policies/` (12 policies) + `app/Domain/*/Policies/` (8 policies).
- `app/Http/{Controllers/Api,Middleware}`, `app/Console/Commands/`, `app/Jobs/`.

## Code & Architecture Conventions
- **Filament v5 `Schema` API**: Multi-page resources extract `Schemas/*Form.php` and `Tables/*Table.php`; `ManageRecords` resources define `form()`/`table()` inline.
- **Permissions**: Spatie Teams (`school_id`) + Shield (`<Action>:<Model>`, `View:<Page>`) + 21 `ApiPermission` dot-notation keys (`RequireApiPermission`), `Gate::before` bypass for `super_admin`, `DataScope` query scoping, `PrivilegeEscalationGuard`, and `PreventsDeletionWithRelations` global delete hooks in `AppServiceProvider`.
- **Soft-Delete Uniqueness**: Soft-deleted tables use a virtual `_not_deleted` generated column in composite `UNIQUE` indexes.

## Commands
- **Dev**: `composer dev` (`php artisan dev`) | `npm run dev` (`vp dev`)
- **Test**: `composer test` (lint + phpstan + pest) | `php artisan test --compact`
- **Lint / Format**: `composer lint` (`pint --parallel`) | `npm run check` (`vp check`)
- **Types**: `composer types:check` (`phpstan analyse`, level 7) | `npm run types:check` (`tsc --noEmit`)
- **Build**: `npm run build` (`vp build`)

## Documentation Rule
> When you add or change a feature, API route, or data model, update the matching file in `docs/` in the same change.

## Related Project
- **Mobile App**: `../school-epresence-mobile` (Laravel 13 + NativePHP Mobile v4.6 — *SchoolAbsen Parent* for guardians + staff self-attendance).
- **Shared Surface**: `/api/v1/*` REST contract, Laravel Sanctum bearer tokens (`parent:access`, `leave:create`), and core domain models (`User`, `Guardian`, `Person`, `AttendanceDay`, `LeaveRequest`, `Announcement`, `Identifier`, `BiometricConsent`) cached in mobile SQLite.
- **API Change Rule**: Record all API changes in `docs/CHANGELOG-API.md`.
