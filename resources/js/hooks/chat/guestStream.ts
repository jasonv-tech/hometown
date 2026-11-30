import type { Dispatch, SetStateAction } from 'react';
import { postGuestMessage, type GuestTurn } from './guestRequest';
import type { AuthReason, ChatMessage, GuestReply } from './types';
import { eachEvent } from '@/lib/sse';

interface StreamEvent {
    event: string;
    data: GuestReply;
}

function parseEvent(eventString: string): StreamEvent | null {
    let event = '';
    let data = '';
    for (const line of eventString.split('\n')) {
        if (line.startsWith('event: ')) {
            event = line.substring(7);
        } else if (line.startsWith('data: ')) {
            data = line.substring(6);
        }
    }

    if (!event || !data) return null;
    try {
        return { event, data: JSON.parse(data) as GuestReply };
    } catch {
        return null;
    }
}

export interface StreamTarget {
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>;
    setIsAITyping: Dispatch<SetStateAction<boolean>>;
    onRequireAuth: ((reason: AuthReason, summary: string) => void) | undefined;
}

/** The reply as it streams in: one message, growing, then closed with what the reply decided. */
class StreamedReply {
    private content = '';
    private readonly id = Date.now() + 1;
    added = false;
    countsAsAnswer = true;

    private readonly target: StreamTarget;

    constructor(target: StreamTarget) {
        this.target = target;
    }

    token(chunk: string): void {
        this.content += chunk;
        const content = this.content;
        if (this.added) {
            this.target.setMessages((prev) => prev.map((msg) => (msg.id === this.id ? { ...msg, content } : msg)));
            return;
        }

        this.added = true;
        this.target.setIsAITyping(false);
        this.target.setMessages((prev) => [
            ...prev,
            {
                id: this.id,
                content,
                role: 'assistant',
                created_at: new Date().toISOString(),
                metadata: { isStreaming: true },
            },
        ]);
    }

    done(data: GuestReply): void {
        const content = this.content;
        const metadata = {
            isStreaming: false,
            action: data.action,
            zipcode: data.zipcode,
            service_hint: data.service_hint,
            estimated_price: data.estimated_price,
            require_auth: data.require_auth,
        };
        this.target.setMessages((prev) =>
            prev.map((msg) => (msg.id === this.id ? { ...msg, content, metadata } : msg)),
        );
        if (data.require_auth) {
            const reason: AuthReason = data.budget_exceeded ? 'limit' : 'booking';
            setTimeout(() => this.target.onRequireAuth?.(reason, content), 1500);
            this.countsAsAnswer = false;
        }
    }
}

/** Applies one event to the reply; true once the stream is over, whether finished or failed before a word. */
function applyEvent(parsed: StreamEvent | null, reply: StreamedReply): boolean {
    if (!parsed) return false;
    switch (parsed.event) {
        case 'token':
            reply.token(parsed.data.chunk ?? '');
            return false;
        case 'done':
            reply.done(parsed.data);
            return true;
        case 'error':
            if (reply.added) throw new Error(parsed.data.message ?? 'Streaming error');
            return true;
        default:
            return false;
    }
}

/** Reads the events of one stream into the reply, until the server says it is done. */
function readEvents(body: ReadableStream<Uint8Array>, reply: StreamedReply): Promise<void> {
    return eachEvent(body, (raw) => applyEvent(parseEvent(raw), reply));
}

/**
 * The reply streamed token by token. False when streaming is not available or failed before a word arrived, so the
 * caller falls back to the plain endpoint.
 */
export async function streamGuestReply(
    turn: GuestTurn,
    target: StreamTarget,
    onComplete: (countsAsAnswer: boolean) => void,
): Promise<boolean> {
    try {
        const response = await postGuestMessage('/api/chat/stream', 'text/event-stream', turn);
        if (!response.ok || !response.body) return false;
        const reply = new StreamedReply(target);
        await readEvents(response.body, reply);
        if (!reply.added) return false;
        onComplete(reply.countsAsAnswer);

        return true;
    } catch {
        return false;
    }
}
