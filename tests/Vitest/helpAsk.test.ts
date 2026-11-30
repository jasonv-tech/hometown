import { describe, it, expect, vi, afterEach } from 'vitest';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

// "Ask a question" on the help center shows an answer a model wrote. It must
// reach the page as text: markup in it is shown, never run. This runs the
// page's own script, as it ships in the Blade layout.
const layout = readFileSync(resolve(__dirname, '../../resources/views/web/help/_layout.blade.php'), 'utf8');
// The opening tag is one line (its nonce comes from Blade); the script is what follows it.
const script = /<script[^\n]*\n([\s\S]*?)<\/script>/.exec(layout)?.[1] ?? '';

function byId(id: string): HTMLElement {
    const el = document.getElementById(id);
    if (!el) throw new Error(`#${id} is not on the page`);
    return el;
}

function answering(body: string, status: number): void {
    vi.stubGlobal(
        'fetch',
        vi.fn(() => Promise.resolve(new Response(body, { status }))),
    );
}

function mount(): void {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
    document.body.innerHTML = `
        <input id="ai-ask-input" value="How do I close a job?">
        <button id="ai-ask-btn">Ask</button>
        <div id="ai-ask-answer" hidden></div>`;
    // eslint-disable-next-line @typescript-eslint/no-implied-eval -- runs the layout's inline script, as the browser does
    (new Function(script) as () => void)();
    document.dispatchEvent(new Event('DOMContentLoaded'));
}

describe('the help center answer', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('shows a written answer as text, markup and all', async () => {
        answering(
            JSON.stringify({
                answer: 'Open the job <img src=x onerror="window.ran=1"> and tap Done.',
                citations: [],
            }),
            200,
        );
        mount();

        byId('ai-ask-btn').click();
        const answer = byId('ai-ask-answer');
        await vi.waitFor(() => {
            expect(answer.textContent).toContain('Open the job');
        });

        expect(answer.querySelector('img')).toBeNull();
        expect(answer.textContent).toContain('<img src=x onerror="window.ran=1">');
    });

    it('says an error page is not an answer', async () => {
        answering('<!doctype html><title>Error</title>', 500);
        mount();

        byId('ai-ask-btn').click();

        await vi.waitFor(() => {
            expect(byId('ai-ask-answer').textContent).toBe(
                "We couldn't get an answer right now. Try searching the articles instead.",
            );
        });
    });
});
