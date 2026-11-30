import type { XpResponse } from '@/hooks/useXpToast';
import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';
import type { Connection } from './types';

interface ConnectionReply extends XpResponse {
    success?: boolean;
    connection?: Connection;
}

function post(url: string, body?: unknown): Promise<Response> {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });
}

/** Asks a pro from the directory to connect; the new pending connection, or null when it failed. */
export async function inviteFromDirectory(contactId: number): Promise<Connection | null> {
    const data = await readJson<ConnectionReply>(
        await post('/portal/contractor/network/invite', { connected_user_id: contactId, via: 'directory' }),
    );
    return data.success && data.connection ? data.connection : null;
}

/** Accepts an invite; the reply carries the connection and the XP earned. */
export async function acceptInvite(id: number): Promise<ConnectionReply | null> {
    const data = await readJson<ConnectionReply>(await post(`/portal/contractor/network/${String(id)}/accept`));
    return data.success && data.connection ? data : null;
}

/** A link the pro can share with someone not yet on the platform; null when it could not be made. */
export async function inviteByEmail(email: string, note: string): Promise<string | null> {
    const res = await post('/portal/contractor/network/invite-by-email', { email, note: note || null });
    const data = await readJson<{ invite_url?: string }>(res);
    return res.ok && data.invite_url ? data.invite_url : null;
}
