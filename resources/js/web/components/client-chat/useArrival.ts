import { useEffect, useRef } from 'react';
import { api } from '@/lib/api';
import { csrfToken } from '@/lib/csrf';
import { NEW_AI_THREAD, type Message, type ThreadLite } from './types';
import type { ClientThread } from './useClientThread';

type ArrivalActions = Pick<ClientThread, 'openThread' | 'startNewAiChat' | 'setTab' | 'setMessages' | 'setCards'>;

interface Arrival {
    threadId: string | null;
    bookingReady: boolean;
    prompt: string;
    fresh: boolean;
}

/**
 * Why the customer opened the chat. The thread their guest chat became (migrate-session left it in sessionStorage)
 * wins over the address, because /portal/chat is where sign-up lands and that thread is not in the URL.
 */
function takeArrival(): Arrival {
    const migratedThreadId = sessionStorage.getItem('wf_migrated_thread_id');
    const bookingReady = sessionStorage.getItem('wf_booking_ready') === '1';
    if (migratedThreadId) sessionStorage.removeItem('wf_migrated_thread_id');
    if (bookingReady) sessionStorage.removeItem('wf_booking_ready');
    // Two address shapes: /portal/chat/{id} and the older ?chat={id}.
    const params = new URLSearchParams(window.location.search);
    const pathMatch = /\/portal\/(?:chat|client\/messages)\/(\d+)/.exec(window.location.pathname);
    return {
        threadId: migratedThreadId ?? pathMatch?.[1] ?? params.get('chat'),
        bookingReady,
        prompt: params.get('q')?.trim() ?? '',
        fresh: params.get('new') === '1',
    };
}

/**
 * Confirms the booking the guest chat left ready, on the migrated thread's own endpoint, then reloads it so the
 * assistant's confirmation shows.
 */
async function confirmWaitingBooking(threadId: string, thread: ArrivalActions): Promise<void> {
    await fetch(`/portal/chat/${threadId}/send`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ message: 'Confirm the booking', is_ai_message: true }),
    });
    const refreshed = await api.get<{ messages?: Message[]; scheduling_complete?: boolean }>(
        `/portal/chat/${threadId}/messages`,
    );
    if (refreshed.success && refreshed.data) {
        const { messages, scheduling_complete: complete } = refreshed.data;
        thread.setMessages(messages ?? []);
        thread.setCards((prev) => ({ ...prev, schedulingComplete: Boolean(complete) }));
    }
}

function openById(threadId: string, bookingReady: boolean, threads: ThreadLite[], thread: ArrivalActions): void {
    const found = threads.find((t) => String(t.id) === threadId);
    if (found) thread.setTab(found.is_ai_chat ? 'ai' : 'services');
    // An id the list does not have is loaded on its own; openThread takes its name from the server.
    const target = found ?? { ...NEW_AI_THREAD, id: Number(threadId), chat_name: 'Loading…' };
    void thread
        .openThread(target)
        .then(() => (bookingReady ? confirmWaitingBooking(threadId, thread) : undefined))
        .catch(() => undefined);
}

function arrive(
    arrival: Arrival,
    threads: ThreadLite[],
    thread: ArrivalActions,
    firstPrompt: (prompt: string) => void,
): void {
    if (arrival.threadId) {
        openById(arrival.threadId, arrival.bookingReady, threads, thread);
        return;
    }
    if (arrival.fresh || arrival.prompt) {
        if (arrival.prompt) firstPrompt(arrival.prompt);
        thread.startNewAiChat();
        window.history.replaceState(null, '', '/portal/chat');
        return;
    }
    const firstAi = threads.find((t) => t.is_ai_chat);
    if (window.matchMedia('(min-width: 1024px)').matches && firstAi) void thread.openThread(firstAi);
}

/**
 * Opens what the customer came for, once: a thread by id, a fresh chat (?new=1, or ?q= as its first message), or on a
 * desktop the latest assistant thread so the right pane is not empty.
 */
export function useArrival(thread: ArrivalActions, threads: ThreadLite[], firstPrompt: (prompt: string) => void): void {
    const doneRef = useRef(false);

    useEffect(() => {
        if (doneRef.current) return;
        doneRef.current = true;
        arrive(takeArrival(), threads, thread, firstPrompt);
    }, [threads, thread, firstPrompt]);
}
