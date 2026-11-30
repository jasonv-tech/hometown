import { csrfToken } from '@/lib/csrf';

const BASE = '/portal/contractor/messages';

export function getJson(path: string): Promise<Response> {
    return fetch(`${BASE}${path}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
}

export function postJson(path: string, body: unknown): Promise<Response> {
    return fetch(`${BASE}${path}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
}
