import type { User } from './user';
import type { Appointment } from './appointments';

interface ChatThread {
    id: number;
    origin_type: string | null;
    origin_id: number | null;
    is_ai_chat: boolean;
    ai_price_hint: string | null;
    ai_budget: number | null;
    appointment_id: number | null;
    is_ai_generating: boolean;
    session_id: string | null;
    is_guest: boolean;
    migrated_at: string | null;
    created_at: string;
    updated_at: string;
    messages?: ChatMessage[];
    participants?: ChatParticipant[];
    appointment?: Appointment;
}

interface ChatMessage {
    id: number;
    thread_id: number;
    user_id: number | null;
    role: 'user' | 'assistant' | 'system';
    content: string;
    metadata: Record<string, unknown> | null;
    created_at: string;
    updated_at: string;
    user?: User;
    attachments?: ChatAttachment[];
}

interface ChatParticipant {
    id: number;
    thread_id: number;
    user_id: number | null;
    joined_at: string;
    user?: User;
}

interface ChatAttachment {
    id: number;
    message_id: number;
    url: string;
    thumbnail_url: string | null;
    original_name: string;
    created_at: string;
}

export interface ChatThreadWithLatestMessage extends ChatThread {
    messages: [ChatMessage];
    participants: ChatParticipant[];
}
