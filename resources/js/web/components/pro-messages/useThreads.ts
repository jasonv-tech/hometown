import { useState, type Dispatch, type SetStateAction } from 'react';
import { usePageFlag, usePageProps } from '@/hooks/usePageProps';
import { readJson } from '@/lib/json';
import { getJson, postJson } from './requests';
import { reason, type Message, type Thread } from './threads';

const NO_THREADS: Thread[] = [];

/** An error said beside the box of the conversation it belongs to, and nowhere else. */
interface ThreadError {
    threadId: number;
    text: string;
}

/** A sent message is the newest one, and a reply by hand takes a text conversation over from Homie. */
function afterSend(prev: Thread[], threadId: number, sent: { content: string; created_at: string }): Thread[] {
    const thread = prev.find((t) => t.id === threadId);
    if (!thread) return prev;
    return [
        { ...thread, ai_answering: false, unread: false, last_message: sent },
        ...prev.filter((t) => t.id !== threadId),
    ];
}

/** The next page of older conversations, added under the ones already there. */
function useOlderThreads(setThreads: Dispatch<SetStateAction<Thread[]>>) {
    const [hasMore, setHasMore] = useState(usePageFlag('has-more'));
    const [page, setPage] = useState(1);
    const [loadingOlder, setLoadingOlder] = useState(false);
    const [olderFailed, setOlderFailed] = useState(false);

    const loadOlder = async (): Promise<void> => {
        setLoadingOlder(true);
        setOlderFailed(false);
        try {
            const res = await getJson(`/list?page=${String(page + 1)}`);
            if (!res.ok) throw new Error(String(res.status));
            const data = await readJson<{ threads?: Thread[]; has_more?: boolean }>(res);
            setThreads((prev) => [...prev, ...(data.threads ?? []).filter((t) => !prev.some((p) => p.id === t.id))]);
            setHasMore(Boolean(data.has_more));
            setPage((p) => p + 1);
        } catch {
            setOlderFailed(true);
        } finally {
            setLoadingOlder(false);
        }
    };

    return { hasMore, loadingOlder, olderFailed, loadOlder };
}

export interface Threads {
    threads: Thread[];
    setThreads: Dispatch<SetStateAction<Thread[]>>;
    hasMore: boolean;
    loadingOlder: boolean;
    olderFailed: boolean;
    loadOlder: () => Promise<void>;
    sendingId: number | null;
    send: (threadId: number, text: string, onSent: (message: Message) => void) => Promise<boolean>;
    switching: boolean;
    setHomie: (threadId: number, answering: boolean) => Promise<void>;
    error: ThreadError | null;
    clearError: () => void;
}

/** The pro's conversations: the list, older pages, sending, and handing a text conversation to Homie or back. */
export function useThreads(): Threads {
    const [threads, setThreads] = useState(usePageProps<Thread[]>('threads', NO_THREADS));
    const older = useOlderThreads(setThreads);
    const [sendingId, setSendingId] = useState<number | null>(null);
    const [switching, setSwitching] = useState(false);
    const [error, setError] = useState<ThreadError | null>(null);

    const send = async (threadId: number, text: string, onSent: (message: Message) => void): Promise<boolean> => {
        setSendingId(threadId);
        setError(null);
        try {
            const res = await postJson(`/${String(threadId)}/send`, { message: text });
            if (!res.ok) {
                setError({ threadId, text: await reason(res, 'Your message didn’t go through. Try again.') });
                return false;
            }
            const data = await readJson<{ message?: Message }>(res);
            const sent = {
                content: data.message?.content ?? text,
                created_at: data.message?.created_at ?? new Date().toISOString(),
            };
            setThreads((prev) => afterSend(prev, threadId, sent));
            if (data.message) onSent(data.message);
            return true;
        } catch {
            setError({ threadId, text: 'We couldn’t reach the server. Check your connection and try again.' });
            return false;
        } finally {
            setSendingId(null);
        }
    };

    const setHomie = async (threadId: number, answering: boolean): Promise<void> => {
        setSwitching(true);
        setError(null);
        try {
            const res = await postJson(`/${String(threadId)}/homie`, { answering });
            if (!res.ok) throw new Error(String(res.status));
            const data = await readJson<{ ai_answering?: boolean }>(res);
            setThreads((prev) =>
                prev.map((t) => (t.id === threadId ? { ...t, ai_answering: Boolean(data.ai_answering) } : t)),
            );
        } catch {
            const text = answering
                ? 'We couldn’t hand this conversation to Homie. Try again.'
                : 'We couldn’t take this conversation over from Homie. Try again.';
            setError({ threadId, text });
        } finally {
            setSwitching(false);
        }
    };

    return {
        threads,
        setThreads,
        ...older,
        sendingId,
        send,
        switching,
        setHomie,
        error,
        clearError: () => {
            setError(null);
        },
    };
}
