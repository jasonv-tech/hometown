# Dashboard screenshot tooling

This directory contains a Playwright test that snaps every portal page
(contractor + client + admin) at multiple viewports. The screenshots are
saved under `tests/Playwright/__screenshots__/<viewport>/<route>.png` and
are intended to feed the visual-audit subagent.

## Quick start

```bash
# 1. Make sure you have a test contractor + client + admin account
#    seeded in the local DB (or pointed at a staging URL).

# 2. Set credentials in your environment
export PLAYWRIGHT_BASE_URL="https://wfskills.com"        # or http://127.0.0.1:8000
export PLAYWRIGHT_TEST_EMAIL="contractor@example.com"
export PLAYWRIGHT_TEST_PASSWORD="..."
export PLAYWRIGHT_CLIENT_EMAIL="client@example.com"
export PLAYWRIGHT_CLIENT_PASSWORD="..."
export PLAYWRIGHT_ADMIN_EMAIL="admin@example.com"
export PLAYWRIGHT_ADMIN_PASSWORD="..."

# 3. Run the suite
npx playwright test dashboard-screenshots \
  --project=desktop-chromium \
  --project=mobile \
  --project=tablet
```

Each test is gated by its env-var so partial credential sets just skip the
corresponding section. The HTML report opens at `playwright-report/index.html`
when something fails.

## Viewports

The Playwright config (`playwright.config.ts`) already defines:
- `desktop-chromium` — Desktop Chrome
- `mobile` — iPhone 14
- `tablet` — iPad (gen 7)

All three run by default.

## What the audit agent does

Once screenshots exist on disk, an Explore subagent compares each frame to the
2026 cockpit brief and reports any page that:
- Still shows generic "No data" / "Nothing here yet" copy
- Has a KPI card without an empty-state CTA
- Has visible vertical gaps (`min-h-[]`, `py-10/12/16`)
- Uses the dated `border-l-4` accent rail
- Hard-codes indigo/violet/purple in body copy or chips
- Doesn't render the Setup Progress sidebar checklist for an empty contractor
- Has duplicated greetings in the topbar AND hero

The audit returns a punchlist of `{file, route, issue}` triples.
