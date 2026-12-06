# API Changelog (`/api/v1`)

> **Companion Mobile App**: [`../school-epresence-mobile`](../school-epresence-mobile) (Laravel 13 + NativePHP Mobile).
> Record every addition, modification, deprecation, or removal to `/api/v1/*` routes, headers, auth/permissions, validation rules, or JSON response shapes here in the same change.

## Compatibility Policy
- **Minimum App Version**: Enforced by `App\Http\Middleware\EnforceMinimumAppVersion` (`X-App-Version` / `X-Client-Version` < `1.0.0` returns `426 Upgrade Required`).
- **Breaking Changes**: Removing fields, renaming JSON keys, tightening validation, or changing auth/permission requirements require coordinating with `../school-epresence-mobile` (`App\Services\SchoolApiClient`) and bumping `EnforceMinimumAppVersion` if needed.

## Entry Format

```markdown
## [YYYY-MM-DD] - Short Summary
### Added
- `METHOD /api/v1/...` — description (auth, permission, impact on mobile app)

### Changed
- `METHOD /api/v1/...` — what changed (breaking: yes/no)

### Deprecated / Removed
- `METHOD /api/v1/...` — reason and migration path
```

---

<!-- Add new entries below this line -->

## [2026-12-06] - Mobile Error Telemetry, App Update Notifier & FCM HTTP v1 Fixes
### Changed
- `POST /api/v1/parent/leave-requests` — now also accepts `child_id` alias for `person_id` and `permission`/`other` type aliases for `permit`/`excused` (breaking: no).
- `POST /api/v1/parent/devices` — falls back to `User` polymorphic tokenable when user has no `Guardian` profile (breaking: no).
- `FcmPushNotificationService` — upgraded to support **FCM HTTP v1 API** (`FIREBASE_CREDENTIALS` / `FIREBASE_PROJECT_ID` with cached Google OAuth2 JWT) alongside legacy fallback.

## [2026-12-06] - Mobile Error Telemetry & App Update Notifier Endpoints
### Added
- `POST /api/v1/mobile/errors` — accepts single or batched (`reports[]`) mobile crash/JS/API/manual bug reports (`throttle:mobile-telemetry`), optionally links authenticated Sanctum user/school, scrubs sensitive keys/tokens, deduplicates open issues by SHA-256 fingerprint, and surfaces them in Filament (`MobileErrorLogResource`).
- `GET /api/v1/mobile/version` — returns the latest published `MobileAppRelease` for `platform` (`android`/`ios`) and evaluates `update_available` + `is_mandatory` against client `version` / `version_code` (`X-App-Version`, `X-App-Version-Code`), paired with `MobileAppReleaseResource` push notifications.

## [2026-12-05] - Child Subject Attendance & Weekly Schedule Endpoints
### Added
- `GET /api/v1/parent/children/{id}/schedule` — returns the child's weekly active `TimetableSession` list (`day_of_week`, `subject_code`, `subject_name`, `teacher_name`, `start_time`, `end_time`, `room`) merged with today's `SessionAttendance` status (`today_status`, `today_source`, `today_remarks`, `today_recorded_at`). Requires `auth:sanctum`, `ability:parent:access`, `permission:api.parent.children.view`. Consumed by `../school-epresence-mobile` (`SchoolApiClient::getSchedule()`, `ScheduleController`).

### Changed
- `GET /api/v1/parent/children/{id}/today` — added non-breaking `subject_attendances` array listing today's timetable sessions merged with `SessionAttendance` status, plus `early_departure_minutes` and `notes` inside `attendance` (breaking: no).
- `GET /api/v1/parent/children/{id}/attendance` — added non-breaking `early_departure_minutes` and `notes` fields to each item in `records[]` (breaking: no).
- `GET /api/v1/parent/updates` — added non-breaking `subject_attendances` array of updated `SessionAttendance` records since `since` (breaking: no).
