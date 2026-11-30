import { useCallback, useRef, useState, type Dispatch, type RefObject, type SetStateAction } from 'react';
import { api } from '@/lib/api';
import {
    cardsOf,
    NEW_AI_THREAD,
    NO_CARDS,
    type AiCards,
    type Message,
    type ThreadLite,
    type ThreadReply,
} from './types';

export type Tab = 'ai' | 'services';

export interface ClientThread {
    activeThread: ThreadLite | null;
    setActiveThread: Dispatch<SetStateAction<ThreadLite | null>>;
    messages: Message[];
    setMessages: Dispatch<SetStateAction<Message[]>>;
    cards: AiCards;
    setCards: Dispatch<SetStateAction<AiCards>>;
    loadingMessages: boolean;
    tab: Tab;
    setTab: (tab: Tab) => void;
    scrollRef: RefObject<HTMLDivElement>;
    inputRef: RefObject<HTMLTextAreaElement>;
    scrollToBottom: () => void;
    openThread: (thread: ThreadLite) => Promise<void>;
    startNewAiChat: () => void;
}

/** The thread as the list knew it, with the name and kind the server has for it. */
function withServerFacts(current: ThreadLite | null, chat: ThreadReply['chat']): ThreadLite | null {
    if (!chat || current?.id !== chat.id) return current;
    return {
        ...current,
        chat_name: chat.chat_name ?? current.chat_name,
        is_ai_chat: chat.is_ai_chat,
        chat_type: chat.is_ai_chat ? 'ai' : 'contractor',
        appointment_id: chat.appointment_id,
    };
}

/** Opening a thread marks it read (no unread badge, no reminder email) and puts it in the address bar. */
function markOpened(threadId: number): void {
    if (threadId <= 0) return;
    api.post(`/portal/chat/${String(threadId)}/read`, {}).catch(() => undefined);
    const target = `/portal/chat/${String(threadId)}`;
    if (window.location.pathname !== target) window.history.replaceState(null, '', target);
}

/** The conversation on the right: which one, its messages, and the cards under them. */
export function useClientThread(): ClientThread {
    const [activeThread, setActiveThread] = useState<ThreadLite | null>(null);
    const [messages, setMessages] = useState<Message[]>([]);
    const [cards, setCards] = useState<AiCards>(NO_CARDS);
    const [loadingMessages, setLoadingMessages] = useState(false);
    const [tab, setTab] = useState<Tab>('ai');
    const scrollRef = useRef<HTMLDivElement>(null);
    const inputRef = useRef<HTMLTextAreaElement>(null);
    // The thread asked for last: a slow answer for one opened earlier must not land on it.
    const openingRef = useRef<number | null>(null);

    const scrollToBottom = useCallback(() => {
        const el = scrollRef.current;
        if (el) el.scrollTop = el.scrollHeight;
    }, []);

    const openThread = useCallback(
        async (thread: ThreadLite) => {
            openingRef.current = thread.id;
            setActiveThread(thread);
            setMessages([]);
            setCards((prev) => ({ ...NO_CARDS, infoRequest: prev.infoRequest, infoNudge: prev.infoNudge }));
            setLoadingMessages(true);
            try {
                const res = await api.get<ThreadReply>(`/portal/chat/${String(thread.id)}/messages`);
                if (openingRef.current !== thread.id || !res.success || !res.data) return;
                const data = res.data;
                // A thread opened from a link was not in the page's list: take its name and kind from the server.
                setActiveThread((current) => withServerFacts(current, data.chat));
                if (data.chat) setTab(data.chat.is_ai_chat ? 'ai' : 'services');
                setMessages(data.messages ?? []);
                setCards(cardsOf(data));
                markOpened(thread.id);
                setTimeout(scrollToBottom, 50);
            } catch {
                // A failed load must never strand the spinner; the finally clears it and the customer can retry.
            } finally {
                if (openingRef.current === thread.id) setLoadingMessages(false);
            }
        },
        [scrollToBottom],
    );

    const startNewAiChat = useCallback(() => {
        openingRef.current = 0;
        setTab('ai');
        setActiveThread(NEW_AI_THREAD);
        setMessages([]);
        // A booking done in the last thread must not hide the time picker in this one.
        setCards(NO_CARDS);
        setLoadingMessages(false);
        setTimeout(() => inputRef.current?.focus(), 50);
    }, []);

    return {
        activeThread,
        setActiveThread,
        messages,
        setMessages,
        cards,
        setCards,
        loadingMessages,
        tab,
        setTab,
        scrollRef,
        inputRef,
        scrollToBottom,
        openThread,
        startNewAiChat,
    };
}
