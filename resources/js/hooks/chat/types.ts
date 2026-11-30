export interface ChatAttachment {
    id: number | string;
    url: string;
    thumbnail_url: string;
    original_name: string;
}

export interface ChatMessage {
    id: number | string;
    content: string;
    role?: 'user' | 'assistant' | 'system' | undefined;
    user_id?: number | null | undefined;
    created_at: string;
    images?: { name: string; preview: string }[] | undefined;
    attachments?: ChatAttachment[] | undefined;
    metadata?: Record<string, unknown> | undefined;
}

/** The job a thread is about, as the chat list sends it (ListPortalChatsAction::job). */
export interface ThreadAppointment {
    id: number;
    status: string;
    scheduled_at: string | null;
    client_name: string;
    address: string | null;
    provider_name: string | null;
    provider_avatar: string | null;
    service_type: string | null;
    price_min: number | string | null;
    price_max: number | string | null;
    price_range: string | null;
    is_closed: boolean;
    contractor_thread_id: number | string | null;
}

export interface ChatThread {
    id: number | string;
    is_ai_chat?: boolean;
    appointment_id?: number | null;
    appointment_data?: ThreadAppointment | null;
    chat_name?: string;
    chat_type?: string;
    last_message?: string | null;
    last_message_time?: string | null;
    updated_at?: string;
    [key: string]: unknown;
}

export interface TimeSlot {
    time_label: string;
    [key: string]: unknown;
}

/** The pro the assistant proposed, with the packages it quoted. */
export interface SelectedOption {
    company_name?: string;
    packages?: { price_range?: string; price?: number | string }[];
    [key: string]: unknown;
}

export interface SchedulingData {
    proposed_times: TimeSlot[] | null;
    selected_option: SelectedOption | null;
    scheduling_complete: boolean;
    appointment_id: number | null;
    contractor_thread_id: string | null;
}

/**
 * Why the guest chat asks the visitor to sign in: a booking is ready to be confirmed, or today's free limit is used
 * (the server's `budget_exceeded`).
 */
export type AuthReason = 'booking' | 'limit';

/** What the guest endpoints answer, streamed or not. */
export interface GuestReply {
    response?: string;
    next_question?: string;
    require_auth?: boolean;
    budget_exceeded?: boolean;
    has_account?: boolean;
    image_limit_reached?: boolean;
    errors?: unknown;
    message?: string;
    action?: string;
    zipcode?: string;
    service_hint?: string;
    estimated_price?: unknown;
    chunk?: string;
}

/** The scheduling part of what the portal endpoints answer. */
export interface SchedulingReply {
    proposed_times?: TimeSlot[];
    selected_option?: SelectedOption | null;
    scheduling_complete?: boolean;
    appointment_id?: number | null;
    contractor_thread_id?: string | null;
}

export interface PortalMessagesReply extends SchedulingReply {
    messages: ChatMessage[];
    chat: ChatThread;
}

export interface PortalSendReply extends SchedulingReply {
    chat_id?: number | string;
    error?: string;
    message?: string;
    errors?: Record<string, string[] | undefined>;
}

export interface ChatListReply {
    chats?: ChatThread[];
    isContractor?: boolean;
}

export const NO_SCHEDULING: SchedulingData = {
    proposed_times: null,
    selected_option: null,
    scheduling_complete: false,
    appointment_id: null,
    contractor_thread_id: null,
};

/** A message from the assistant, written here rather than by the server. */
export function assistantNote(content: string, offset = 1, metadata?: Record<string, unknown>): ChatMessage {
    return {
        id: Date.now() + offset,
        role: 'assistant',
        content,
        created_at: new Date().toISOString(),
        ...(metadata ? { metadata } : {}),
    };
}
