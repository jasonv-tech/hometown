import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';

/** Fails with the server's own message, or the status when it gave none. */
async function failed(res: Response): Promise<never> {
    const data = await readJsonOrNull<{ message?: string }>(res);
    throw new Error(data?.message ?? `Request failed (${String(res.status)})`);
}

export async function postJson<T = unknown>(url: string, body: unknown): Promise<T> {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        body: JSON.stringify(body),
    });
    if (!res.ok) return failed(res);
    return readJson<T>(res);
}

export async function delRequest<T = unknown>(url: string): Promise<T> {
    const res = await fetch(url, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
    });
    if (!res.ok) throw new Error(`Request failed (${String(res.status)})`);
    return readJson<T>(res);
}
