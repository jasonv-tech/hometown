import { useEffect, useState, type Dispatch, type SetStateAction } from 'react';
import { readJson } from '@/lib/json';
import { getJson } from './requests';
import type { Message, Thread } from './threads';

interface Loaded {
    threadId: number;
    messages: Message[];
}

export interface Conversation {
    messages: Message[];
    loading: boolean;
    failed: boolean;
    /** Adds a message the pro just sent, if that conversation is still the one on screen. */
    append: (threadId: number, message: Message) => void;
}

function markRead(threadId: number): (prev: Thread[]) => Thread[] {
    return (prev) => prev.map((t) => (t.id === threadId ? { ...t, unread: false } : t));
}

/** The open conversation's messages; opening it marks it read. */
export function useConversation(activeId: number | null, setThreads: Dispatch<SetStateAction<Thread[]>>): Conversation {
    const [loaded, setLoaded] = useState<Loaded | null>(null);
    const [failedFor, setFailedFor] = useState<number | null>(null);

    useEffect(() => {
        if (activeId == null) return;
        let current = true;
        getJson(`/${String(activeId)}/get`)
            .then(async (r) => {
                if (!r.ok) throw new Error(String(r.status));
                const data = await readJson<{ messages?: Message[] }>(r);
                if (!current) return;
                setLoaded({ threadId: activeId, messages: data.messages ?? [] });
                // Opening it read it.
                setThreads(markRead(activeId));
            })
            .catch(() => {
                if (current) setFailedFor(activeId);
            });
        return () => {
            current = false;
        };
    }, [activeId, setThreads]);

    const here = loaded?.threadId === activeId ? loaded : null;
    const failed = failedFor === activeId && !here;
    return {
        messages: here?.messages ?? [],
        loading: activeId != null && !here && !failed,
        failed,
        append: (threadId, message) => {
            setLoaded((prev) =>
                prev?.threadId === threadId ? { threadId, messages: [...prev.messages, message] } : prev,
            );
        },
    };
}
