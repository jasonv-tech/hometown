import { test, expect } from '@playwright/test';

/**
 * Admin v2 smoke tests. Requires a local server (php artisan serve) + an admin session cookie available via
 * `ADMIN_COOKIE` env (sessionId=...). Skipped gracefully when not set, so CI only runs it when the env is configured.
 * Usage: ADMIN_COOKIE='laravel_session=abc123' npx playwright test
 */

const ADMIN_COOKIE = process.env['ADMIN_COOKIE'];

test.beforeEach(async ({ context }) => {
    if (!ADMIN_COOKIE) test.skip(true, 'ADMIN_COOKIE not set — skipping authenticated smoke test');

    const [name = '', value = ''] = (ADMIN_COOKIE ?? '').split('=');
    await context.addCookies([
        {
            name,
            value,
            url: process.env['PLAYWRIGHT_BASE_URL'] ?? 'http://127.0.0.1:8000',
        },
    ]);
});

const routes = [
    { path: '/dashboard/v2', heading: 'Dashboard' },
    { path: '/dashboard/v2/calls/new', heading: 'New call' },
    { path: '/dashboard/v2/calls/drafts', heading: 'Call drafts' },
    { path: '/dashboard/v2/appointments', heading: 'Appointments' },
    { path: '/dashboard/v2/users', heading: 'Users' },
    { path: '/dashboard/v2/contractors', heading: 'Contractors' },
    { path: '/dashboard/v2/listings', heading: 'Listings' },
    { path: '/dashboard/v2/support', heading: 'Support' },
    { path: '/dashboard/v2/calendar', heading: 'Calendar' },
    { path: '/dashboard/v2/admins', heading: 'Admins' },
    { path: '/dashboard/v2/roles', heading: 'Roles' },
    { path: '/dashboard/v2/activities', heading: 'Activities' },
    { path: '/dashboard/v2/notifications', heading: 'Notifications' },
    { path: '/dashboard/v2/services', heading: 'Services' },
    { path: '/dashboard/v2/client-addresses', heading: 'Customer addresses' },
    { path: '/dashboard/v2/settings', heading: 'Settings' },
    { path: '/dashboard/v2/guide', heading: 'Guide' },
    { path: '/dashboard/v2/profile', heading: 'Your profile' },
];

for (const { path, heading } of routes) {
    test(`renders ${path}`, async ({ page }) => {
        const response = await page.goto(path);
        expect(response?.status(), `expected 2xx on ${path}`).toBeLessThan(400);
        await expect(page.locator('h1')).toContainText(heading);
        await page.screenshot({ path: `test-results/admin-v2${path.replace(/\//g, '_')}.png`, fullPage: true });
    });
}

test('command palette opens on ⌘K', async ({ page }) => {
    await page.goto('/dashboard/v2');
    await page.keyboard.press('Meta+k');
    await expect(page.getByRole('dialog').or(page.getByPlaceholder(/search or run/i))).toBeVisible();
});
