import { useEffect, type Dispatch, type SetStateAction } from 'react';
import { fetchChatList, fetchThread } from './portalRequests';
import type { ChatMessage, ChatThread } from './types';
import type { Scheduling } from './useScheduling';

interface Polled {
    chatId: number | string | undefined;
    setChats: Dispatch<SetStateAction<ChatThread[]>>;
    setIsContractor: Dispatch<SetStateAction<boolean>>;
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>;
    absorb: Scheduling['absorb'];
}

/** The list keeps the previous messages when the server sent the same ones, so nothing re-renders for nothing. */
function sameOrNewer(prev: ChatMessage[], incoming: ChatMessage[]): ChatMessage[] {
    const prevIds = new Set(prev.map((m) => String(m.id)));
    const hasIncomingNew = incoming.some((m) => !prevIds.has(String(m.id)));

    return !hasIncomingNew && incoming.length === prev.length ? prev : incoming;
}

function refreshList({ setChats, setIsContractor }: Polled): void {
    fetchChatList()
        .then((data) => {
            if (!data) return;
            setChats(data.chats ?? []);
            if (typeof data.isContractor === 'boolean') setIsContractor(data.isContractor);
        })
        .catch(() => undefined);
}

function refreshThread(chatId: number | string, { setMessages, absorb }: Polled, stillOpen: () => boolean): void {
    fetchThread(chatId)
        .then((data) => {
            if (!stillOpen() || !data || !Array.isArray(data.messages)) return;
            setMessages((prev) => sameOrNewer(prev, data.messages));
            absorb(data, chatId, 'poll');
        })
        .catch(() => undefined);
}

/** The chat list every 5 seconds, and the open thread every 4, so replies from a pro show up without a reload. */
export function usePortalPolling(polled: Polled): void {
    const { chatId, setChats, setIsContractor, setMessages, absorb } = polled;

    useEffect(() => {
        const interval = setInterval(() => {
            refreshList({ chatId: undefined, setChats, setIsContractor, setMessages, absorb });
        }, 5000);
        return () => {
            clearInterval(interval);
        };
    }, [setChats, setIsContractor, setMessages, absorb]);

    useEffect(() => {
        if (!chatId) return;
        let cancelled = false;
        const interval = setInterval(() => {
            refreshThread(chatId, { chatId, setChats, setIsContractor, setMessages, absorb }, () => !cancelled);
        }, 4000);
        return () => {
            cancelled = true;
            clearInterval(interval);
        };
    }, [chatId, setChats, setIsContractor, setMessages, absorb]);
}
