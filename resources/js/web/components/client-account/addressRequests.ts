import { readJson, readJsonOrNull } from '@/lib/json';
import { csrfToken } from '@/lib/csrf';
import type { Address } from './types';

const FAILED = 'We couldn’t save your changes. Try again.';

function send(url: string, method: string, body?: unknown): Promise<Response> {
    return fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });
}

function fieldsOf(addr: Address) {
    return { line1: addr.line1, line2: addr.line2, city: addr.city, state: addr.state, zipcode: addr.zipcode };
}

/**
 * Saves an address and gives back the list as it now stands. A new one goes through the profile's quick update,
 * which does not return it, so the list is read again.
 */
export async function saveAddress(addr: Address, current: Address[]): Promise<Address[]> {
    const isNew = addr.id === 0;
    const res = isNew
        ? await send('/portal/api/profile-completeness/update', 'POST', { key: 'service_address', ...fieldsOf(addr) })
        : await send(`/portal/client/api/addresses/${String(addr.id)}`, 'POST', {
              ...fieldsOf(addr),
              is_default: addr.is_default,
          });
    if (!res.ok) throw new Error((await readJsonOrNull<{ message?: string }>(res))?.message ?? FAILED);
    if (isNew) {
        const fresh = await fetch('/portal/client/api/addresses', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        return fresh.ok ? readJson<Address[]>(fresh) : current;
    }
    const saved = (await readJson<{ address?: Address }>(res)).address;
    return saved ? current.map((a) => (a.id === saved.id ? saved : a)) : current;
}

export async function removeAddress(addr: Address): Promise<boolean> {
    const res = await send(`/portal/client/api/addresses/${String(addr.id)}`, 'DELETE');
    return res.ok;
}

export function errorText(err: unknown): string {
    return err instanceof Error ? err.message : FAILED;
}
