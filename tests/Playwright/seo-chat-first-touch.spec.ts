import { expect, test, type Page } from '@playwright/test';

// A city page links to the home page with the visitor's question in ?msg=. The question waits in the box and goes
// to Homie on the visitor's first touch of the page, never on load: crawlers open those links by the thousand and
// never touch anything. The send is answered here, so no run ever reaches the model.

const LINK = '/?zip=39501&service=fence-repair&msg=My%20back%20gate%20sags';

async function countSends(page: Page): Promise<() => number> {
    let sends = 0;
    await page.route('**/public-chat/send', async (route) => {
        sends += 1;
        await route.fulfill({
            status: 200,
            contentType: 'application/json',
            body: JSON.stringify({ success: true, messages: [] }),
        });
    });
    return () => sends;
}

test('the question waits on load and goes out on the first touch, once', async ({ page }) => {
    const sends = await countSends(page);
    await page.goto(LINK);
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1500);
    expect(sends()).toBe(0);

    await page.mouse.move(40, 40);
    await page.mouse.down();
    await page.mouse.up();
    await expect.poll(sends, { timeout: 5000 }).toBe(1);

    await page.mouse.move(60, 60);
    await page.waitForTimeout(800);
    expect(sends()).toBe(1);
});

test('touching the box hands the question to the visitor instead of sending it', async ({ page }) => {
    const sends = await countSends(page);
    await page.goto(LINK);
    await page.waitForLoadState('networkidle');
    await page.locator('textarea').first().click();
    await page.waitForTimeout(1200);
    expect(sends()).toBe(0);
    await expect(page.locator('textarea').first()).toHaveValue('My back gate sags');
});
