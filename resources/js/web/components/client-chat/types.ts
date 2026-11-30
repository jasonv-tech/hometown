import type { InfoNudgePayload } from '@/components/chat/InfoNudgeCard';
import type { InfoRequestPayload } from '@/components/chat/InfoRequestForm';
import type { SelectedOption, TimeSlot } from '@/hooks/chat/types';

interface ThreadAppointmentLite {
    id: number;
    status: string;
    scheduled_at: string | null;
    service_type: string | null;
    provider_name: string | null;
    provider_avatar: string | null;
    price_min: number | null;
    price_max: number | null;
    price_range: string | null;
    is_closed: boolean;
}

/** A conversation in the customer's list (ChatController::index). Id 0 is a new one not sent yet. */
export interface ThreadLite {
    id: number;
    is_ai_chat: boolean;
    appointment_id: number | null;
    chat_name: string;
    chat_type: 'ai' | 'contractor';
    updated_at: string | null;
    last_message: string | null;
    last_message_at: string | null;
    appointment: ThreadAppointmentLite | null;
}

export interface Message {
    id: number | string;
    user_id: number | null;
    role: string;
    content: string;
    created_at: string;
    attachments?: { id: number; url: string; thumbnail_url?: string }[];
}

/** An info request or nudge as the server may send it: possibly without the part that makes it worth showing. */
type RawInfoRequest = Omit<InfoRequestPayload, 'fields'> & { fields?: InfoRequestPayload['fields'] | null };
type RawInfoNudge = Omit<InfoNudgePayload, 'cta_url'> & { cta_url?: string | null };

/** What the assistant's last turn put under the conversation. */
export interface AiCardsReply {
    proposed_times?: TimeSlot[] | null;
    selected_option?: SelectedOption | null;
    scheduling_complete?: boolean;
    info_request?: RawInfoRequest | null;
    info_nudge?: RawInfoNudge | null;
}

export interface ThreadReply extends AiCardsReply {
    chat?: { id: number; is_ai_chat: boolean; appointment_id: number | null; chat_name?: string };
    messages?: Message[];
}

export interface SendReply extends AiCardsReply {
    chat_id?: number;
    message?: { id: number; user_id: number | null; content: string; created_at?: string };
    attachments?: Message['attachments'];
    ai_response?: string;
}

export interface AiCards {
    proposedTimes: TimeSlot[] | null;
    selectedContractor: SelectedOption | null;
    schedulingComplete: boolean;
    infoRequest: InfoRequestPayload | null;
    infoNudge: InfoNudgePayload | null;
}

export const NO_CARDS: AiCards = {
    proposedTimes: null,
    selectedContractor: null,
    schedulingComplete: false,
    infoRequest: null,
    infoNudge: null,
};

/** A request with no fields is nothing to fill in. */
function usableRequest(raw: RawInfoRequest | null | undefined): InfoRequestPayload | null {
    const fields = raw?.fields;
    return raw && fields && fields.length > 0 ? { ...raw, fields } : null;
}

/** A nudge with nowhere to go is not shown. */
function usableNudge(raw: RawInfoNudge | null | undefined): InfoNudgePayload | null {
    const ctaUrl = raw?.cta_url;
    return raw && ctaUrl ? { ...raw, cta_url: ctaUrl } : null;
}

/** The cards a whole thread shows when it opens. */
export function cardsOf(reply: AiCardsReply): AiCards {
    return {
        proposedTimes: reply.proposed_times ?? null,
        selectedContractor: reply.selected_option ?? null,
        schedulingComplete: Boolean(reply.scheduling_complete),
        infoRequest: usableRequest(reply.info_request),
        infoNudge: usableNudge(reply.info_nudge),
    };
}

/** A new turn only adds: what it names replaces the card, what it leaves out stays as it was. */
export function cardsAfterTurn(prev: AiCards, reply: AiCardsReply): AiCards {
    return {
        proposedTimes: Array.isArray(reply.proposed_times) ? reply.proposed_times : prev.proposedTimes,
        selectedContractor: reply.selected_option ?? prev.selectedContractor,
        schedulingComplete: prev.schedulingComplete || Boolean(reply.scheduling_complete),
        infoRequest: usableRequest(reply.info_request) ?? prev.infoRequest,
        infoNudge: usableNudge(reply.info_nudge) ?? prev.infoNudge,
    };
}

export const NEW_AI_THREAD: ThreadLite = {
    id: 0,
    is_ai_chat: true,
    appointment_id: null,
    chat_name: 'New conversation',
    chat_type: 'ai',
    updated_at: null,
    last_message: null,
    last_message_at: null,
    appointment: null,
};
