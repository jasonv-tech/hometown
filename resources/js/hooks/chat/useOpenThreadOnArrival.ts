import { useEffect, useRef } from 'react';
import type { ChatThread } from './types';

type LoadThread = (chatId: number | string, chatData?: ChatThread | null) => Promise<void>;

/** The guest chat this visitor just carried into their account, and whether it ended on a booking to confirm. */
export type OnMigrated = (threadId: string, bookingReady: boolean) => void;

interface Arrival {
    threadId: string | null;
    migrated: boolean;
    bookingReady: boolean;
}

/** Reads, once, why the visitor arrived, and clears it so a reload does not repeat it. */
function takeArrival(): Arrival {
    const search = new URLSearchParams(window.location.search);
    const threadFromUrl = search.get('thread');
    const threadFromSession = sessionStorage.getItem('wf_migrated_thread_id');
    const bookingReady = sessionStorage.getItem('wf_booking_ready') === '1';
    if (threadFromSession) sessionStorage.removeItem('wf_migrated_thread_id');
    if (bookingReady) sessionStorage.removeItem('wf_booking_ready');
    if (threadFromUrl) window.history.replaceState({}, '', window.location.pathname);

    return {
        threadId: threadFromSession || threadFromUrl,
        migrated: Boolean(threadFromSession) || search.get('migrated') === '1',
        bookingReady,
    };
}

/**
 * Opens the thread the visitor arrives for: the one their guest chat became when they signed up (session), the one a
 * link names (?thread=), or, after "continue chat", their latest thread once the list is in.
 */
export function useOpenThreadOnArrival(
    loadMessages: LoadThread,
    chats: ChatThread[],
    currentChat: ChatThread | null,
    onMigrated: OnMigrated | undefined,
): void {
    const continueChatRef = useRef(false);

    useEffect(() => {
        if (sessionStorage.getItem('wf_continue_chat') === '1') {
            continueChatRef.current = true;
            sessionStorage.removeItem('wf_continue_chat');
        }
        const { threadId, migrated, bookingReady } = takeArrival();
        if (!threadId) return;
        // A migrated chat is opened by the page, which shows the welcome and confirms a waiting booking.
        if (migrated && onMigrated) onMigrated(threadId, bookingReady);
        else void loadMessages(threadId);
    }, [loadMessages, onMigrated]);

    useEffect(() => {
        const targetChat = chats[0];
        if (!continueChatRef.current || currentChat || !targetChat?.id) return;
        continueChatRef.current = false;
        void loadMessages(targetChat.id, targetChat);
    }, [chats, currentChat, loadMessages]);
}
