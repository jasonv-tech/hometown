import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';

interface Reply {
    connected_to?: string | null;
    error?: string;
    message?: string;
}

export type CodeResult = { ok: true; connectedTo: string | null } | { ok: false; error: string | null };

function post(url: string, body?: unknown): Promise<Response> {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'include',
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });
}

/** The server's reason, when it gave one. */
const reasonOf = (data: Reply): string | null => data.error ?? data.message ?? null;

/** Checks the code; throws only when the request never reached the server. */
export async function verifyCode(code: string): Promise<CodeResult> {
    const response = await post('/verify-email', { code });
    const data = await readJson<Reply>(response);
    return response.ok ? { ok: true, connectedTo: data.connected_to ?? null } : { ok: false, error: reasonOf(data) };
}

/** Sends a new code; null when it went out, else the server's reason. Throws when the request never left. */
export async function resendCode(): Promise<{ sent: boolean; error: string | null }> {
    const response = await post('/verify-email/resend');
    const data = await readJson<Reply>(response);
    return { sent: response.ok, error: response.ok ? null : reasonOf(data) };
}
