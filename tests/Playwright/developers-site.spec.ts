import { expect, test } from '@playwright/test';

// developers.wfskills.com as a reader walks it, against the built site (scripts/quality/ci.sh docs
// serves it on 127.0.0.1:3333). DOCS_URL points it elsewhere, such as the published site.
const docs = process.env['DOCS_URL'] ?? 'http://127.0.0.1:3333';

// CHROMIUM_PATH runs the walk in an installed Chromium when Playwright's own build is missing.
if (process.env['CHROMIUM_PATH']) {
    test.use({ launchOptions: { executablePath: process.env['CHROMIUM_PATH'] } });
}

test.describe('the documentation site', () => {
    test('the home page leads to the quickstart, which shows a real sandbox answer', async ({ page }) => {
        await page.goto(`${docs}/`);
        await page.getByRole('link', { name: /Make your first estimate/ }).click();
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Make your first estimate');
        await expect(page.getByText('"status": "priced"').first()).toBeVisible();
    });

    test('the reference shows the request, the responses and a curl sample', async ({ page }) => {
        await page.goto(`${docs}/docs/reference/create-estimate`);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Estimate a job');
        await expect(page.getByText('Idempotency-Key').first()).toBeVisible();
        await expect(page.getByText('curl', { exact: false }).first()).toBeVisible();
    });

    test('every error code has a page the type URL points to', async ({ page }) => {
        await page.goto(`${docs}/docs/errors`);
        await page.getByRole('link', { name: 'api_key_paused' }).first().click();
        await expect(page).toHaveURL(/\/docs\/errors\/api-key-paused$/);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('API key paused');
    });

    test('the try-it page loads the contract', async ({ page }) => {
        await page.goto(`${docs}/reference-try/`);
        await expect(page.getByText('Estimate a job').first()).toBeVisible({ timeout: 15_000 });
    });

    test('the changelog lists the versions and a page reads in Spanish', async ({ page }) => {
        await page.goto(`${docs}/changelog`);
        await expect(page.getByText('Version 2026-10-05').first()).toBeVisible();
        await page.goto(`${docs}/es/docs/quickstart`);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Haz tu primera estimación');
    });

    test('llms.txt lists the pages as Markdown', async ({ request }) => {
        const body = await (await request.get(`${docs}/llms.txt`)).text();
        expect(body).toContain('https://developers.wfskills.com/docs/quickstart.md');
        const page = await (await request.get(`${docs}/docs/quickstart.md`)).text();
        expect(page).toContain('# Make your first estimate');
    });
});
