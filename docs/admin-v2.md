# Admin V2

The new admin panel lives alongside the legacy `/dashboard/*` routes on `/dashboard/v2/*`. It runs on Inertia + React with a scoped design system (`[data-admin-v2]`) and is gated by the per-user `admin_v2` feature flag (`App\Support\Features::adminV2`).

## Commit history (this rewrite)

| Commit | Scope |
|---|---|
| Admin v2 Phase 0 — foundations | CI workflow, Inertia adapter + shared props, design tokens, admin shell, command palette, first SDKs |
| Admin v2 Phase 1 — Call Panel | 3-column intake with live quote + AI copilot, idempotent commit flow, call draft lifecycle, audit trail |
| Admin v2 Phase 2 — migration | V2 controllers for the 20 admin resources, DataTable pattern, audit-driven fixes, unit tests |

## Enabling for a user

```sql
UPDATE users SET admin_v2_opt_in = 1 WHERE email = 'you@hometown.com';
```

Or toggle the switch on `/dashboard/v2/profile`. When the flag is off, requests to `/dashboard/v2/*` redirect back to the legacy dashboard.

To flip the flag for *everyone* (not recommended until migration is complete):

```
FEATURE_ADMIN_V2=true
```

## Routes

All routes live in `routes/admin-v2.php`. They share the middleware stack wired in `bootstrap/app.php`:

```
['web', 'auth', 'admin', 'admin.v2', HandleInertiaRequests::class]
```

## Feature flag pattern

New work follows the `App\Support\Features` helper. Add a method and a `config/features.php` entry:

```php
public static function myFlag(?User $user = null): bool
{
    if (config('features.my_flag.enabled') === true) return true;
    if (! config('features.my_flag.per_user', true)) return false;
    return (bool) ($user?->my_flag_enabled ?? false);
}
```

## Frontend conventions

- Pages live in `resources/js/admin/pages/{feature}/{page}.tsx` and must use `<Shell>` from `@/admin/layouts/shell`.
- Reusable primitives are in `@/admin/ui/*` and compositions in `@/admin/patterns/*`. Pages never import from `resources/js/components/ui` (legacy v1).
- Server state goes through `@tanstack/react-query`; local transient state uses `zustand`.
- Zod schemas mirror Laravel Form Requests. Keep them under `features/{feature}/schema.ts`.

## Tests

```bash
# PHP
vendor/bin/pint --test
php artisan test

# TS / React
npm run typecheck
npm run test:unit      # vitest
npm run test:e2e       # playwright (requires local server + ADMIN_COOKIE env)
```

## Migration checklist

Track functional parity per page below. Check each when the v2 version matches or beats v1 behaviour.

- [x] Dashboard — KPIs + recent appointments
- [x] Call Panel — new / drafts / detail
- [x] Appointments — list + detail
- [x] Users — list + detail
- [x] Contractors — list + detail
- [x] Pending contractors — list + approve/reject
- [x] Listings — list
- [x] Support — list + ticket view
- [x] Calendar — month view
- [x] Contractor calendar — placeholder page (uses AvailabilityService)
- [x] Contractor availability — placeholder page (uses ProviderAvailability)
- [x] Admins — list
- [x] Roles — role matrix
- [x] Activities — log
- [x] Notifications — campaigns
- [x] Services — specialty taxonomy
- [x] Client addresses — list
- [x] Profile — edit
- [x] Settings — feature flags + shortcuts
- [x] Guide — onboarding playbook

## Feature highlights (Phase 5)

- **Command palette** — `⌘K` opens the palette; remote search hits
  `/dashboard/v2/api/search` and groups hits by Users / Contractors /
  Appointments / Listings (debounced 250ms).
- **DataTable** — sortable columns (`sortable: true` + controlled `sort` prop),
  row selection + `bulkActions` drawer, 1-click CSV export on every table.
- **Dashboard chart** — ECharts 14-day intake series auto-refreshes every 60s
  via TanStack Query; pulls from `/dashboard/v2/api/analytics/call-intake`.
- **Appointment transitions** — detail page surfaces only the legal next states
  driven by `AppointmentStatus::canTransitionTo()` and dispatches the existing
  `UpdateAppointmentStatusAction`.
- **Contractor availability editor** — work-day picker, vacation chips, and
  multi-window time range editor; writes through `AvailabilityController` onto
  `ProviderAvailability`.
- **Support flows** — reply, resolve, close directly from the ticket detail.
- **Notifications composer** — audience + channel selector, delegates to
  `NotificationService::sendNotification`.
- **Listings / Admins / Pending Contractors** — full CRUD; approve/reject logs
  reviewer notes via `spatie/laravel-activitylog`.
- **Profile** — password change with `current_password` validation.
- **Guest caller extraction** — `RegisterGuestCallerAction` is the single
  entry point for phone-identified callers, reused by the Call Panel today and
  ready for the WhatsApp/Google Voice inbound path.

## Tests

```bash
vendor/bin/pint --test            # PHP style
php artisan test                  # PHPUnit (Unit\Admin\V2\CallDraftLockTest green)
npm run typecheck                 # tsc --project tsconfig.admin.json
npm run test:unit                 # Vitest (13 tests across formatters + store)
npm run test:e2e                  # Playwright (ADMIN_COOKIE env required)
```

Seed an admin to exercise the UI end-to-end:

```bash
php artisan db:seed --class=Database\\Seeders\\AdminV2Seeder
# default: admin-v2@hometown.local / AdminV2!123
```

## Known follow-ups

- Playwright CI lane (currently skipped unless `ADMIN_COOKIE` is set).
- Swap the CommandPalette remote search to MeiliSearch once the index lands.
- Move CallDraft lock acquire/release into middleware so every mutation is
  covered (current enforcement lives in the controller).
