import { csrfToken } from '@/lib/csrf';

/** A response body read as the shape the endpoint promises. The server's contract is the type, not a runtime check. */
export async function readJson<T>(response: Response): Promise<T> {
    return (await response.json()) as T;
}

/** The same, for a body that may not be JSON at all; null when it is not. */
export async function readJsonOrNull<T>(response: Response): Promise<T | null> {
    try {
        return (await response.json()) as T;
    } catch {
        return null;
    }
}

/**
 * Posts a portal form as JSON: null when it went in, else the server's message or the fallback. Throws when the server
 * can't be reached, so the caller can say so.
 */
export async function postForm(url: string, body: unknown, fallback: string): Promise<string | null> {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    if (res.ok) return null;
    const answer = await readJsonOrNull<{ message?: string }>(res);
    return answer?.message ?? fallback;
}
