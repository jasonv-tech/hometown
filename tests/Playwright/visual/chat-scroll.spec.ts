import { test, expect } from '@playwright/test';

/**
 * Chat viewport / scroll correctness. Spawns the harness, clicks into the first AI thread, injects 40 fake messages,
 * and asserts that the composer is still visible at the bottom + the messages container is the only scroll surface.
 * More in docs/internal/audit/chat-scroll.spec.ts.md.
 */

const HARNESS_HOST = process.env['HARNESS_BASE_URL'] ?? process.env['PLAYWRIGHT_BASE_URL'];

/** Forty alternating bubbles in the chat's scroll list, made in the page. */
function injectMessages(): void {
    const scroll = document.querySelector<HTMLElement>('div[class*="overscroll-contain"]');
    if (!scroll) return;
    let ul = scroll.querySelector('ul');
    if (!ul) {
        ul = document.createElement('ul');
        ul.className = 'space-y-3';
        scroll.appendChild(ul);
    }
    for (let i = 0; i < 40; i++) {
        const li = document.createElement('li');
        li.className = i % 2 === 0 ? 'flex justify-start' : 'flex justify-end';
        const bubble = document.createElement('div');
        bubble.className = `max-w-[85%] rounded-2xl px-3.5 py-2 text-sm ${i % 2 === 0 ? 'bg-primary/10' : 'bg-primary text-primary-foreground'}`;
        bubble.textContent = `Message ${String(i + 1)}: ${'lorem ipsum '.repeat(5)}`;
        li.appendChild(bubble);
        ul.appendChild(li);
    }
    scroll.scrollTop = scroll.scrollHeight;
}

const fakeThread = {
    id: 42,
    is_ai_chat: true,
    appointment_id: null,
    chat_name: 'AI Assistant',
    chat_type: 'ai',
    updated_at: new Date().toISOString(),
    last_message: 'Hi there.',
    last_message_at: new Date().toISOString(),
    appointment: null,
};

const props = {
    user: {
        id: 1,
        first_name: 'Ada',
        last_name: 'Lovelace',
        email: 'ada@demo.test',
        is_contractor: false,
        active_profile: 'client',
    },
    threads: [fakeThread],
};

const encoded = Buffer.from(JSON.stringify(props)).toString('base64');
const url = `/tests/Playwright/visual/harness.html?page=client-chat&props=${encodeURIComponent(encoded)}`;

test.describe('chat viewport scroll integrity', () => {
    test.beforeAll(async ({ request }, info) => {
        if (!HARNESS_HOST) info.skip(true, 'HARNESS_BASE_URL not set');
        try {
            const r = await request.get(`${HARNESS_HOST ?? ''}/public/build/manifest.json`, { timeout: 3000 });
            if (!r.ok()) throw new Error('no manifest');
        } catch {
            info.skip(true, 'harness unreachable');
        }
    });

    test('client chat keeps composer visible after many messages', async ({ page }, info) => {
        await page.goto(url);
        // Wait until the chat list button shows up (React mounted).
        await page.getByRole('button', { name: /new ai chat/i }).waitFor({ timeout: 15_000 });
        await page.waitForTimeout(400);

        // On mobile the thread list renders first and the conversation is hidden;
        // click the first thread row to open the conversation pane.
        const threadButtons = page.locator('ul li button');
        if (
            await threadButtons
                .first()
                .isVisible()
                .catch(() => false)
        ) {
            await threadButtons
                .first()
                .click({ trial: false, force: true })
                .catch(() => null);
            await page.waitForTimeout(600);
        }

        // Inject 40 fake messages directly, so no backend is needed.
        await page.evaluate(injectMessages);

        await page.waitForTimeout(500);

        // Composer input (the visible textarea) must be in the viewport.
        const composer = page.locator('textarea').first();
        await expect(composer).toBeVisible();
        const box = await composer.boundingBox();
        expect(box).not.toBeNull();
        const vh = await page.evaluate(() => window.innerHeight);
        expect((box?.y ?? 0) + (box?.height ?? 0)).toBeLessThanOrEqual(vh + 1);

        // Body should NOT scroll, only the inner container does.
        const bodyScroll = await page.evaluate(() => document.documentElement.scrollTop + document.body.scrollTop);
        expect(bodyScroll).toBe(0);

        const proj = info.project.name.includes('mobile') ? 'mobile' : 'desktop';
        await page.screenshot({
            path: `tests/Playwright/screenshots/chat-scroll-${proj}.png`,
            fullPage: false,
        });
    });
});
