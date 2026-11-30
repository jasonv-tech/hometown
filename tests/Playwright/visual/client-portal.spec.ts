import { test } from '@playwright/test';
import { fixtures } from './fixtures';

/**
 * Client portal v2 visual audit. Same harness approach as contractor-portal, mounts each page against the production
 * bundle with deterministic fixture data on both desktop and mobile breakpoints. npm run build npx http-server. -p 4173
 * HARNESS_BASE_URL=http://127.0.0.1:4173 \ npx playwright test tests/Playwright/visual/client-portal.spec.ts
 */

const HARNESS_HOST = process.env['HARNESS_BASE_URL'] ?? process.env['PLAYWRIGHT_BASE_URL'];

const clientPages = [
    'client-dashboard',
    'client-appointments',
    'client-appointment-detail',
    'client-chat',
    'client-messages',
    'client-invoices',
    'client-invoice-detail',
    'client-reviews',
    'client-favorites',
    'client-notifications',
] as const;

const harnessUrl = (page: string, props: unknown) => {
    const encoded = Buffer.from(JSON.stringify(props)).toString('base64');
    return `/tests/Playwright/visual/harness.html?page=${encodeURIComponent(page)}&props=${encodeURIComponent(encoded)}`;
};

test.describe('client portal v2 visuals', () => {
    test.beforeAll(async ({ request }, testInfo) => {
        if (!HARNESS_HOST) {
            testInfo.skip(true, 'HARNESS_BASE_URL / PLAYWRIGHT_BASE_URL not set — skipping client visual tests');
            return;
        }
        try {
            const r = await request.get(HARNESS_HOST + '/public/build/manifest.json', { timeout: 3000 });
            if (!r.ok()) throw new Error('manifest missing');
        } catch {
            testInfo.skip(true, `Harness server at ${HARNESS_HOST} not reachable`);
        }
    });

    for (const page of clientPages) {
        test(`renders ${page}`, async ({ page: browserPage }, testInfo) => {
            const props = (fixtures as Record<string, unknown>)[page];
            if (!props) {
                testInfo.skip(true, `no fixture for ${page}`);
                return;
            }
            await browserPage.goto(harnessUrl(page, props));
            // wait for the shell to mount (any aside tagged as primary nav)
            await browserPage.waitForSelector('aside', { timeout: 10_000 }).catch(() => null);
            await browserPage.waitForTimeout(800);
            const path = `${testInfo.outputDir}/${page}-${testInfo.project.name}.png`;
            await browserPage.screenshot({ path, fullPage: true });
        });
    }
});
