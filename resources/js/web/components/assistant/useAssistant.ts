import { useCallback, useEffect, useRef, useState } from 'react';
import {
    FALLBACK_SUGGESTIONS,
    fetchSuggestions,
    queryAssistant,
    type ChatMessage,
    type SuggestionChip,
} from './assistantData';

const message = (role: ChatMessage['role'], text: string, extra: Partial<ChatMessage> = {}): ChatMessage => ({
    id: `${role}-${String(Date.now())}`,
    role,
    text,
    timestamp: new Date(),
    ...extra,
});

export interface Assistant {
    messages: ChatMessage[];
    isTyping: boolean;
    suggestions: SuggestionChip[];
    send: (text: string) => Promise<void>;
}

/** The conversation with Homie: what was said, whether Homie is answering, and the chips to start with. */
export function useAssistant(): Assistant {
    const [messages, setMessages] = useState<ChatMessage[]>([]);
    const [isTyping, setIsTyping] = useState(false);
    const [suggestions, setSuggestions] = useState<SuggestionChip[]>(FALLBACK_SUGGESTIONS);

    useEffect(() => {
        void fetchSuggestions().then(setSuggestions);
    }, []);

    const send = useCallback(
        async (raw: string): Promise<void> => {
            const text = raw.trim();
            if (!text || isTyping) return;
            setMessages((prev) => [...prev, message('user', text)]);
            setIsTyping(true);
            const history = messages.map((m) => ({ role: m.role, content: m.text }));
            try {
                const response = await queryAssistant(text, history);
                const reply = response.text || "I couldn't process that request. Try asking something else.";
                setMessages((prev) => [...prev, message('assistant', reply, { cards: response.cards ?? [] })]);
            } catch {
                setMessages((prev) => [
                    ...prev,
                    message('assistant', 'I couldn’t reach the server. Try again in a minute.'),
                ]);
            } finally {
                setIsTyping(false);
            }
        },
        [messages, isTyping],
    );

    return { messages, isTyping, suggestions, send };
}

/**
 * The page asks Homie something with a `homie:prompt` event (the Business Brief chips): the bar opens and sends it.
 * The listener stays for the page's life and calls the latest send through a ref, which knows the open conversation.
 */
export function usePromptEvents(open: (text: string) => void, send: (text: string) => Promise<void>): void {
    const sendRef = useRef(send);
    const openRef = useRef(open);
    useEffect(() => {
        sendRef.current = send;
        openRef.current = open;
    });
    useEffect(() => {
        let timer: ReturnType<typeof setTimeout> | undefined;
        const onPrompt = (e: Event) => {
            e.preventDefault();
            const detail: unknown = (e as CustomEvent<unknown>).detail;
            if (typeof detail !== 'string' || !detail.trim()) return;
            openRef.current(detail);
            // After a tick, so the open bar renders and the input takes focus first.
            timer = setTimeout(() => {
                void sendRef.current(detail);
            }, 60);
        };
        window.addEventListener('homie:prompt', onPrompt);
        return () => {
            clearTimeout(timer);
            window.removeEventListener('homie:prompt', onPrompt);
        };
    }, []);
}

/** A click outside the panel or Escape closes it. */
export function useClosesOutside(
    open: boolean,
    close: () => void,
    containerRef: React.RefObject<HTMLDivElement>,
): void {
    useEffect(() => {
        if (!open) return undefined;
        const onClick = (e: MouseEvent) => {
            if (containerRef.current && e.target instanceof Node && !containerRef.current.contains(e.target)) close();
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') close();
        };
        document.addEventListener('mousedown', onClick);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onClick);
            document.removeEventListener('keydown', onKey);
        };
    }, [open, close, containerRef]);
}
