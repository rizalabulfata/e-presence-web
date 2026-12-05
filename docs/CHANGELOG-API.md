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
