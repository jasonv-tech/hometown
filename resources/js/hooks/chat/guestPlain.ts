import { readJson } from '@/lib/json';
import { postGuestMessage, type GuestTurn } from './guestRequest';
import type { AuthReason, GuestReply } from './types';

/** What the plain endpoint's answer means for the conversation. */
export type PlainOutcome =
    | { kind: 'say'; content: string; countsAsAnswer: boolean }
    | { kind: 'auth'; content: string; reason: AuthReason }
    | { kind: 'blocked' }
    | { kind: 'imageLimit' }
    | { kind: 'nothing' };

/** A refusal: bad input, an account that must sign in, or the photo limit for today. */
async function refusalOutcome(response: Response): Promise<PlainOutcome> {
    const data = await readJson<GuestReply>(response);
    if (response.status === 422) {
        const errors = JSON.stringify(data.errors ?? data.message ?? 'Unknown error');
        return { kind: 'say', content: `Validation error: ${errors}`, countsAsAnswer: false };
    }
    if (response.status === 403 && data.has_account) return { kind: 'blocked' };
    if (response.status === 429 && data.image_limit_reached) return { kind: 'imageLimit' };

    return { kind: 'nothing' };
}

async function outcomeOf(response: Response): Promise<PlainOutcome> {
    if ([422, 403, 429].includes(response.status)) return refusalOutcome(response);
    if (!response.ok) return { kind: 'nothing' };

    const data = await readJson<GuestReply>(response);
    if (data.require_auth) {
        const content = data.response ?? data.next_question ?? 'Please create an account to confirm your booking.';
        return { kind: 'auth', content, reason: data.budget_exceeded ? 'limit' : 'booking' };
    }

    const content = data.response ?? data.next_question ?? 'I apologize, I had trouble processing that.';
    return { kind: 'say', content, countsAsAnswer: true };
}

/** The reply in one piece from /public-chat/send, used when streaming is not there. */
export async function plainGuestReply(turn: GuestTurn): Promise<PlainOutcome> {
    try {
        return await outcomeOf(await postGuestMessage('/public-chat/send', 'application/json', turn));
    } catch {
        return {
            kind: 'say',
            content: "I'm having trouble connecting right now. Try again in a minute.",
            countsAsAnswer: false,
        };
    }
}
