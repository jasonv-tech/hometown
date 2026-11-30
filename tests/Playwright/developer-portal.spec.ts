import { expect, test, type Cookie, type Locator, type Page } from '@playwright/test';

// Walk 2 of the E3 rail: every portal page, a test key made, used in the playground, read in the logs
// and revoked. Needs PLAYWRIGHT_BASE_URL, PLAYWRIGHT_DEV_EMAIL and PLAYWRIGHT_DEV_PASSWORD of an owner,
// and a site whose PLATFORM_PLAYGROUND_BASE reaches its own API.

const email = process.env['PLAYWRIGHT_DEV_EMAIL'] ?? '';
const password = process.env['PLAYWRIGHT_DEV_PASSWORD'] ?? '';

test.skip(email === '' || password === '', 'needs PLAYWRIGHT_DEV_EMAIL and PLAYWRIGHT_DEV_PASSWORD');
test.describe.configure({ mode: 'serial' });

const PAGES = [
    ['/portal/developer', 'Dashboard'],
    ['/portal/developer/keys', 'Keys'],
    ['/portal/developer/usage', 'Usage'],
    ['/portal/developer/logs', 'Request logs'],
    ['/portal/developer/billing', 'Billing'],
    ['/portal/developer/retention', 'Retention'],
    ['/portal/developer/playground', 'Playground'],
] as const;

let session: Cookie[] = [];

// One sign-in per run: the login form allows ten attempts a minute.
test.beforeAll(async ({ browser }) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto('/login');
    await page.getByRole('textbox', { name: 'Email' }).fill(email);
    await page.getByRole('textbox', { name: 'Password' }).fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(/\/portal\//);
    session = await context.cookies();
    await context.close();
});

async function signIn(page: Page): Promise<void> {
    await page.context().addCookies(session);
}

/** Waits for the change to show; when the page asks for the password first, gives it and waits again. */
async function confirmIfAsked(page: Page, done: Locator): Promise<void> {
    const dialog = page.getByRole('dialog', { name: 'Confirm your password' });
    await expect(dialog.or(done).first()).toBeVisible();
    if (await dialog.isVisible()) {
        await dialog.getByRole('textbox', { name: 'Password' }).fill(password);
        await dialog.getByRole('button', { name: 'Confirm' }).click();
    }
    await expect(done).toBeVisible();
}

let secret = '';
let keyName = '';

test('every page of the portal opens with its title and no error', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    await signIn(page);
    for (const [path, title] of PAGES) {
        await page.goto(path);
        await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
    }
    expect(errors).toEqual([]);
});

test('a test key is made and its secret shown once', async ({ page }, info) => {
    keyName = `Walk ${info.project.name} ${String(Date.now())}`;
    await signIn(page);
    await page.goto('/portal/developer/keys');
    await page.getByRole('button', { name: 'New key' }).first().click();
    await page.getByLabel('Name').fill(keyName);
    await page.getByRole('button', { name: 'Create key' }).click();
    const shown = page.getByRole('dialog', { name: 'Your new key' });
    await confirmIfAsked(page, shown);
    secret = (await shown.locator('code').textContent()) ?? '';
    expect(secret).toMatch(/^hw_test_[0-9A-Za-z]{38}$/);
    await shown.getByRole('button', { name: 'I saved it' }).click();
    await expect(page.getByText(keyName, { exact: true })).toBeVisible();
});

test('the playground prices sandbox:priced with that key, and the logs keep the call', async ({ page }) => {
    await signIn(page);
    await page.goto('/portal/developer/playground');
    await page.getByLabel('Test key').fill(secret);
    await page.getByRole('button', { name: 'Send' }).click();
    await expect(page.getByText('200', { exact: true })).toBeVisible({ timeout: 15_000 });
    await expect(page.getByRole('list').filter({ hasText: 'Scope' })).toBeVisible();

    await page.goto('/portal/developer/logs');
    await page.getByRole('tab', { name: 'Test' }).click();
    await page.getByText('POST /v1/estimates').first().click();
    await expect(page.getByText('Send it again')).toBeVisible();
    await expect(page.getByText('sandbox:priced').first()).toBeVisible();
});

test('the key is revoked from its menu', async ({ page }) => {
    await signIn(page);
    await page.goto('/portal/developer/keys');
    await page.getByRole('button', { name: `Actions for ${keyName}` }).click();
    await page.getByRole('menuitem', { name: 'Revoke' }).click();
    await page.getByRole('button', { name: 'Revoke' }).click();
    await confirmIfAsked(page, page.getByRole('row', { name: new RegExp(keyName) }).getByText('Revoked'));
});
