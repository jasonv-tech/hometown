import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const publicRoutes = [
    { path: '/', name: 'home' },
    { path: '/about', name: 'about' },
    { path: '/how-it-works', name: 'how-it-works' },
    { path: '/pricing', name: 'pricing' },
    { path: '/contact', name: 'contact' },
];

async function setTheme(page: Page, theme: 'light' | 'dark'): Promise<void> {
    await page.addInitScript((t) => {
        try {
            localStorage.setItem('theme', t);
        } catch {
            // Storage blocked: the page keeps its default theme.
        }
    }, theme);
}

test.describe('public landing — SEO + headers', () => {
    for (const route of publicRoutes) {
        test(`${route.name}: SEO + security headers`, async ({ page }) => {
            const response = await page.goto(route.path, { waitUntil: 'domcontentloaded' });
            expect(response).not.toBeNull();
            expect(response?.status()).toBeLessThan(400);

            const headers = response?.headers() ?? {};
            expect(headers['x-content-type-options']).toBe('nosniff');
            expect(headers['referrer-policy']).toMatch(/strict-origin/);
            expect(headers['x-frame-options']).toBeDefined();
            expect(headers['permissions-policy']).toContain('camera=()');
            expect(headers['content-security-policy-report-only'] || headers['content-security-policy']).toContain(
                "default-src 'self'",
            );

            await expect(page).toHaveTitle(/Hometown Workforce|About|How It Works|Pricing|Contact/i);

            const description = await page.locator('meta[name="description"]').getAttribute('content');
            expect(description).not.toBeNull();
            expect(description?.length ?? 0).toBeGreaterThan(40);

            const canonical = await page.locator('link[rel="canonical"]').getAttribute('href');
            expect(canonical).toMatch(/^https?:\/\//);

            const og = await page.locator('meta[property="og:title"]').getAttribute('content');
            expect(og).not.toBeNull();

            const twitter = await page.locator('meta[name="twitter:card"]').getAttribute('content');
            expect(twitter).toBe('summary_large_image');

            const jsonLdCount = await page.locator('script[type="application/ld+json"]').count();
            expect(jsonLdCount).toBeGreaterThanOrEqual(1);

            const h1Count = await page.locator('main h1').count();
            expect(h1Count).toBeLessThanOrEqual(1);
        });
    }
});

test.describe('public landing — accessibility (dark + light)', () => {
    for (const route of publicRoutes) {
        for (const theme of ['light', 'dark'] as const) {
            test(`${route.name} (${theme}) — 0 serious axe violations`, async ({ page }) => {
                await setTheme(page, theme);
                await page.goto(route.path, { waitUntil: 'networkidle' });

                const results = await new AxeBuilder({ page })
                    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
                    .disableRules(['color-contrast']) // checked separately to produce a readable failure
                    .analyze();

                const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
                expect.soft(serious, JSON.stringify(serious, null, 2)).toHaveLength(0);
            });
        }
    }
});

test.describe('public landing — visual parity (dark + light)', () => {
    for (const route of publicRoutes) {
        for (const theme of ['light', 'dark'] as const) {
            test(`${route.name} (${theme}) — screenshot`, async ({ page }, testInfo) => {
                await setTheme(page, theme);
                await page.goto(route.path, { waitUntil: 'networkidle' });
                await page.waitForTimeout(400); // let aurora/animations settle
                await testInfo.attach(`${route.name}-${theme}-${testInfo.project.name}`, {
                    body: await page.screenshot({ fullPage: true, animations: 'disabled' }),
                    contentType: 'image/png',
                });
            });
        }
    }
});
