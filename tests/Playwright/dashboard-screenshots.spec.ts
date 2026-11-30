import { test, expect, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Dashboard screenshot suite, runs against an authenticated session and snaps every portal page (contractor + client +
 * admin) into `tests/Playwright/__screenshots__/<viewport>/<route>.png`. More in
 * docs/internal/audit/dashboard-screenshots.spec.ts.md.
 */

const OUTPUT = join(__dirname, '__screenshots__');

/** Routes to capture under each authenticated session. */
const CONTRACTOR_ROUTES = [
    '/portal/contractor',
    '/portal/contractor/leads',
    '/portal/contractor/quotes',
    '/portal/contractor/invoices',
    '/portal/contractor/customers',
    '/portal/contractor/calendar',
    '/portal/contractor/messages',
    '/portal/contractor/tasks',
    '/portal/contractor/earnings',
    '/portal/contractor/payments',
    '/portal/contractor/network',
    '/portal/contractor/referrals',
    '/portal/contractor/reviews',
    '/portal/contractor/quests',
    '/portal/contractor/leaderboard',
    '/portal/contractor/analytics',
    '/portal/contractor/verification',
    '/portal/contractor/public-profile',
    '/portal/contractor/daily-briefing',
    '/portal/contractor/projects',
    '/portal/contractor/invites',
    '/portal/account',
];

const CLIENT_ROUTES = [
    '/portal/client',
    '/portal/client/appointments',
    '/portal/client/invoices',
    '/portal/client/quotes',
    '/portal/client/reviews',
    '/portal/client/favorites',
    '/portal/client/activity',
    '/portal/client/notifications',
    '/portal/client/referrals',
    '/portal/chat',
    '/portal/client/account',
];

const ADMIN_ROUTES = [
    '/dashboard/v2',
    '/dashboard/v2/verifications',
    '/dashboard/v2/pending-contractors',
    '/dashboard/v2/calendar',
    '/dashboard/v2/help',
    '/dashboard/v2/notifications',
    '/dashboard/v2/listings',
];

/** The suite skips itself when the account is not set, so a missing one is never read. */
const env = (name: string): string => process.env[name] ?? '';

/** Slugify a route for filename use. */
const slug = (r: string) =>
    r
        .replace(/^\//, '')
        .replace(/[/?]/g, '_')
        .replace(/[^a-z0-9_]+/gi, '-') || 'root';

/** Login via Laravel form submit. */
async function login(page: Page, email: string, password: string) {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await Promise.all([page.waitForLoadState('networkidle'), page.click('button[type="submit"]')]);
}

/** Snap one route and save full-page PNG. */
async function snap(page: Page, viewport: string, route: string) {
    const dir = join(OUTPUT, viewport);
    mkdirSync(dir, { recursive: true });
    await page.goto(route, { waitUntil: 'networkidle' });
    // Allow framer-motion mount + AI summary fetch + bunny font swap
    await page.waitForTimeout(1500);
    await page.screenshot({
        path: join(dir, `${slug(route)}.png`),
        fullPage: true,
    });
}

test.describe('Contractor portal screenshots', () => {
    test.skip(!process.env['PLAYWRIGHT_TEST_EMAIL'], 'Set PLAYWRIGHT_TEST_EMAIL + PLAYWRIGHT_TEST_PASSWORD to run');

    test('snap each contractor page', async ({ page }, testInfo) => {
        await login(page, env('PLAYWRIGHT_TEST_EMAIL'), env('PLAYWRIGHT_TEST_PASSWORD'));
        for (const route of CONTRACTOR_ROUTES) {
            await snap(page, testInfo.project.name, route);
        }
        expect(true).toBe(true);
    });
});

test.describe('Client portal screenshots', () => {
    test.skip(
        !process.env['PLAYWRIGHT_CLIENT_EMAIL'],
        'Set PLAYWRIGHT_CLIENT_EMAIL + PLAYWRIGHT_CLIENT_PASSWORD to run',
    );

    test('snap each client page', async ({ page }, testInfo) => {
        await login(page, env('PLAYWRIGHT_CLIENT_EMAIL'), env('PLAYWRIGHT_CLIENT_PASSWORD'));
        for (const route of CLIENT_ROUTES) {
            await snap(page, `${testInfo.project.name}-client`, route);
        }
        expect(true).toBe(true);
    });
});

test.describe('Admin v2 screenshots', () => {
    test.skip(!process.env['PLAYWRIGHT_ADMIN_EMAIL'], 'Set PLAYWRIGHT_ADMIN_EMAIL + PLAYWRIGHT_ADMIN_PASSWORD to run');

    test('snap each admin page', async ({ page }, testInfo) => {
        await login(page, env('PLAYWRIGHT_ADMIN_EMAIL'), env('PLAYWRIGHT_ADMIN_PASSWORD'));
        for (const route of ADMIN_ROUTES) {
            await snap(page, `${testInfo.project.name}-admin`, route);
        }
        expect(true).toBe(true);
    });
});
