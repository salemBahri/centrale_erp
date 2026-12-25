# Phase 1 (foundation): status

Branch: `phase-1/foundation`. Verified by `bash scripts/check.sh` (PHPUnit, Vitest, production build).

## Delivered

| Area | What exists |
|---|---|
| Access | Login/logout, profile (name, email, password). No self-registration, no password reset, no account deletion. |
| Domain core | Pure PHP rules under `app/Domain` (no framework), guarded by `DomainPurityTest`. |
| Test safety | Tests refuse to run on a database whose name does not end with `_test`. |
| Audit | Append-only `audit_logs`; automatic for `User`; explicit entries with mandatory reason for stock corrections, post-start cancellations, consumption and planning overrides. Passwords are never stored in it. |
| Settings | `settings` table, catalog with types and defaults, cached reader for the domain, `ChangeSetting` action (permission, validation, audit). Seeded: `overconsumption_percent`, `overconsumption_policy`, `advance_required_for_planning`. |
| Languages | Arabic (RTL), French, English. One `lang/<locale>.json` per language, used by Laravel and React. Saved per user and per session. |
| Interface | Sidebar layout, self-hosted fonts (Figtree, Noto Sans Arabic), form field, data table, confirm dialog, toasts, friendly error pages. |

## Decisions still open

- `overconsumption_policy` default is `override_with_permission`. It is a proposal and needs confirmation.
- `settings.manage` is held only by the seeded administrator (`AccessServiceProvider`). Replaced by real permissions in the roles-and-permissions phase.
- Validation messages ("The email field is required") are English in French and Arabic. A translation package is to be added after checking PHP 8.5 compatibility.
- Production database user must not have UPDATE or DELETE on `audit_logs`.
- No continuous integration yet.

## Before merging into `main`

1. `bash scripts/check.sh` passes.
2. `php artisan migrate:fresh --seed` works on a development database; the administrator can sign in.
3. By hand: sign in, change language to Arabic (layout flips, Arabic font), change profile name (toast), open `/no-such-page` with `RABT_ERROR_PAGES=true`.
4. Pull request reviewed; merge; delete the branch.
