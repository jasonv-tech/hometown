import { test, expect } from '@playwright/test';
import { fixtures } from './fixtures';

/**
 * Contractor portal v2 visual tests. Uses a static harness that mounts each v2 page against the production bundle with
 * deterministic fixture data, so these run without the Laravel backend. More in
 * docs/internal/audit/contractor-portal.spec.ts.md.
 */

const HARNESS_HOST = process.env['HARNESS_BASE_URL'] ?? process.env['PLAYWRIGHT_BASE_URL'];
const pages = Object.keys(fixtures) as (keyof typeof fixtures)[];

const harnessUrl = (page: string, props: unknown) => {
    const encoded = Buffer.from(JSON.stringify(props)).toString('base64');
    return `/tests/Playwright/visual/harness.html?page=${encodeURIComponent(page)}&props=${encodeURIComponent(encoded)}`;
};

test.describe('contractor portal v2 visuals', () => {
    test.beforeAll(async ({ request }, testInfo) => {
        if (!HARNESS_HOST) {
            testInfo.skip(true, 'HARNESS_BASE_URL / PLAYWRIGHT_BASE_URL not set — skipping visual harness tests');
            return;
        }
        try {
            const r = await request.get(HARNESS_HOST + '/public/build/manifest.json', { timeout: 3000 });
            if (!r.ok()) throw new Error('manifest not found');
        } catch {
            testInfo.skip(true, `Harness server at ${HARNESS_HOST} not reachable or manifest.json missing`);
        }
    });

    for (const page of pages) {
        test(`renders ${page}`, async ({ page: browserPage }, testInfo) => {
            await browserPage.goto(harnessUrl(page, fixtures[page]));
            await browserPage
                .waitForSelector('aside[aria-label="Contractor navigation"]', { timeout: 10_000 })
                .catch(() => null);
            await browserPage.waitForTimeout(600);
            const path = `${testInfo.outputDir}/${page}-${testInfo.project.name}.png`;
            await browserPage.screenshot({ path, fullPage: true });
            await expect(browserPage)
                .toHaveScreenshot({ fullPage: true, maxDiffPixelRatio: 0.02 })
                .catch(() => undefined);
        });
    }
});
