import type { XpResponse } from '@/hooks/useXpToast';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { PassForm, Referral } from './types';

function post(url: string, body?: unknown): Promise<Response> {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });
}

type Reply = XpResponse & { success?: boolean; referral?: Referral };

/** Passes a job to the network, or to one pro; the new referral, or null when it was not made. */
export async function passJob(form: PassForm): Promise<Referral | null> {
    const res = await post('/portal/contractor/referrals', {
        appointment_id: form.appointment_id ? Number(form.appointment_id) : null,
        to_user_id: form.to_user_id ? Number(form.to_user_id) : null,
        reason: form.reason || null,
        commission_bps: form.commission_bps || 0,
        expires_in_hours: form.expires_in_hours || 72,
    });
    const data = await readJsonOrNull<Reply>(res);
    return data?.success && data.referral ? data.referral : null;
}

/** Claims or cancels a referral; the reply when it worked, with the XP it earned. */
export async function referralAction(id: number, action: 'accept' | 'cancel'): Promise<Reply | null> {
    const data = await readJsonOrNull<Reply>(await post(`/portal/contractor/referrals/${String(id)}/${action}`));
    return data?.success ? data : null;
}

export type Settled = { url: string } | { status: string | undefined } | { error: string };

/** Pays a commission by card (a Stripe page to go to) or marks it settled between the two pros. */
export async function settle(id: number, method: 'stripe' | 'offline'): Promise<Settled> {
    const res = await post(`/portal/contractor/referrals/settlements/${String(id)}/settle`, { method });
    const data = await readJsonOrNull<{ url?: string | null; status?: string; message?: string }>(res);
    if (typeof data?.url === 'string') return { url: data.url };
    if (res.ok) return { status: data?.status };
    return { error: data?.message ?? 'That did not work.' };
}
