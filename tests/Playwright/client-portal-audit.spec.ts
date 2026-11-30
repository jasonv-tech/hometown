import { test, expect } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const EMAIL = process.env['CLIENT_EMAIL'];
const PASSWORD = process.env['CLIENT_PASSWORD'];

const outDir = path.join(process.cwd(), 'tests/Playwright/screenshots/client');
fs.mkdirSync(outDir, { recursive: true });

const routes = [
    { slug: 'dashboard', url: '/portal/client' },
    { slug: 'appointments', url: '/portal/client/appointments' },
    { slug: 'chat', url: '/portal/chat' },
    { slug: 'messages', url: '/portal/client/messages' },
    { slug: 'invoices', url: '/portal/client/invoices' },
    { slug: 'reviews', url: '/portal/client/reviews' },
    { slug: 'favorites', url: '/portal/client/favorites' },
    { slug: 'notifications', url: '/portal/client/notifications' },
];

test.describe('client portal v2 audit', () => {
    test.beforeAll(() => {
        if (!EMAIL || !PASSWORD) {
            test.skip(true, 'CLIENT_EMAIL / CLIENT_PASSWORD env vars required');
        }
    });

    for (const { slug, url } of routes) {
        test(`${slug} renders`, async ({ page }, info) => {
            const login = await page.goto('/login');
            expect(login?.status() ?? 0).toBeLessThan(500);
            await page
                .getByLabel(/email/i)
                .first()
                .fill(EMAIL ?? '');
            await page
                .getByLabel(/password/i)
                .first()
                .fill(PASSWORD ?? '');
            await Promise.all([
                page.waitForLoadState('networkidle'),
                page.getByRole('button', { name: /sign in|log in/i }).click(),
            ]);

            const res = await page.goto(url);
            expect(res?.status() ?? 0).toBeLessThan(500);
            await page.waitForLoadState('networkidle');
            await page.waitForTimeout(800);

            const viewport = info.project.name.includes('mobile') ? 'mobile' : 'desktop';
            await page.screenshot({
                path: path.join(outDir, `${slug}-${viewport}.png`),
                fullPage: true,
            });
        });
    }
});
