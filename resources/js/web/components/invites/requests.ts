import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';
import type { InviteFormData, InviteRow, Stats } from './types';

/** The list as the server has it, with its statuses and dates; null when it could not be read. */
export async function fetchInvites(): Promise<{ invites: InviteRow[]; stats: Stats } | null> {
    const res = await fetch('/portal/contractor/invites', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    return res.ok ? readJson<{ invites: InviteRow[]; stats: Stats }>(res) : null;
}

export type Created =
    { ok: true; link: string | undefined; customerName: string | undefined } | { ok: false; message: string };

/** Makes the link; nothing is emailed or texted from here. Throws when the server could not be reached. */
export async function createInvite(form: InviteFormData): Promise<Created> {
    const res = await fetch('/portal/contractor/api/invites', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
            first_name: form.first_name || null,
            email: form.email || null,
            channel_sent: 'link',
            prefilled_description: form.message || null,
        }),
    });
    const body = await readJsonOrNull<{ message?: string; invite_url?: string; customer_name?: string | null }>(res);
    if (!res.ok) return { ok: false, message: body?.message ?? 'We couldn’t create the link. Try again.' };
    return { ok: true, link: body?.invite_url, customerName: body?.customer_name ?? undefined };
}

/** Copies the new link; true when the clipboard took it. */
export function copyLink(link: string | undefined): Promise<boolean> {
    if (!link) return Promise.resolve(false);
    return navigator.clipboard.writeText(link).then(
        () => true,
        () => false,
    );
}
