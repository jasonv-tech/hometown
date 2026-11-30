import { csrfToken } from '@/lib/csrf';
import type { AiCardsReply } from './types';
import { eachEvent } from '@/lib/sse';

export interface TurnHandlers {
    /** The answer so far, each time a piece arrives. */
    onText: (text: string) => void;
    onDone: (reply: AiCardsReply) => void;
    /** The assistant's turn failed on the server, as booking the chosen time can. */
    onFailed: () => void;
}

/** Stops waiting after this long without a word: the PHP dev server buffers the stream and would hold it forever. */
const SILENCE_LIMIT_MS = 60_000;

/** Applies one event; true once the turn is over. */
function applyEvent(raw: string, state: { text: string }, handlers: TurnHandlers): boolean {
    const match = /event: (\w+)\ndata: (.+)/s.exec(raw.trim());
    const event = match?.[1];
    let payload: AiCardsReply & { chunk?: string } = {};
    try {
        payload = JSON.parse(match?.[2] ?? '') as AiCardsReply & { chunk?: string };
    } catch {
        return false;
    }
    if (event === 'token') {
        state.text += payload.chunk ?? '';
        handlers.onText(state.text);
        return false;
    }
    if (event === 'done') handlers.onDone(payload);
    if (event === 'error') handlers.onFailed();
    return event === 'done' || event === 'error';
}

function readTurn(body: ReadableStream<Uint8Array>, handlers: TurnHandlers): Promise<void> {
    const state = { text: '' };
    return eachEvent(body, (raw) => applyEvent(raw, state, handlers));
}

/** The assistant's answer in an existing thread, token by token. Rejects when the stream breaks or goes silent. */
export async function streamTurn(threadId: number, message: string, handlers: TurnHandlers): Promise<void> {
    const abort = new AbortController();
    const stall = window.setTimeout(() => {
        abort.abort();
    }, SILENCE_LIMIT_MS);
    try {
        const res = await fetch(`/portal/chat/${String(threadId)}/stream`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'text/event-stream', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify({ message }),
            signal: abort.signal,
        });
        if (!res.ok || !res.body) throw new Error('Stream failed');
        await readTurn(res.body, handlers);
    } finally {
        window.clearTimeout(stall);
    }
}

/** A new thread or a message with photos: the plain endpoint, as a form. */
export function postTurn(target: number | 'new', message: string, images: File[]): Promise<Response> {
    const form = new FormData();
    form.append('message', message);
    images.forEach((f, i) => {
        form.append(`images[${String(i)}]`, f);
    });
    return fetch(`/portal/chat/${String(target)}/send`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken() },
        body: form,
    });
}
