import * as React from 'react';
import { toast } from 'sonner';
import { readJsonOrNull } from '@/lib/json';

interface UnreadThread {
    thread_id: number;
    unread_count: number;
    latest_preview: string;
    sender_name: string;
    sent_at: string | null;
}

interface UnreadResponse {
    count: number;
    threads: UnreadThread[];
}

interface ChatNotificationsPollerProps {
    userId?: number | null;
}

/** The unread threads, or none when the server could not say. */
async function unreadThreads(): Promise<UnreadThread[]> {
    const res = await fetch('/portal/chat/unread', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) return [];
    const data = await readJsonOrNull<UnreadResponse>(res);
    return Array.isArray(data?.threads) ? data.threads : [];
}

/** The highest sent_at is the high-water mark. */
function newestOf(threads: UnreadThread[]): string | undefined {
    return threads
        .map((t) => t.sent_at)
        .filter((s): s is string => !!s)
        .sort()
        .pop();
}

function toastNewerThan(threads: UnreadThread[], mark: string): void {
    for (const t of threads) {
        if (t.sent_at && t.sent_at <= mark) continue;
        toast.message(`${t.sender_name} sent you a message`, {
            description: t.latest_preview,
            action: {
                label: 'Open',
                onClick: () => {
                    window.location.href = `/portal/chat/${String(t.thread_id)}`;
                },
            },
            duration: 8000,
        });
    }
}

export function ChatNotificationsPoller({ userId }: ChatNotificationsPollerProps): null {
    const lastSeenRef = React.useRef<string | null>(null);
    const inFlightRef = React.useRef(false);

    React.useEffect(() => {
        if (!userId) return;
        if (typeof window === 'undefined') return;

        const tick = async (): Promise<void> => {
            // Don't poll while the user is actively in the chat surface, their open-thread flow already marks-as-read.
            if (window.location.pathname.startsWith('/portal/chat') || inFlightRef.current) return;
            inFlightRef.current = true;
            try {
                const threads = await unreadThreads();
                const newest = newestOf(threads);
                // Nothing newer than the last toast: keep the tab quiet.
                if (!newest || (lastSeenRef.current && newest <= lastSeenRef.current)) return;
                const previousMark = lastSeenRef.current;
                lastSeenRef.current = newest;
                // The first poll of a session only records the mark: these were unread when the page loaded.
                if (previousMark !== null) toastNewerThan(threads, previousMark);
            } catch {
                // swallowed: the next tick retries.
            } finally {
                inFlightRef.current = false;
            }
        };

        // Kick once now (records the baseline), then every 30s.
        void tick();
        const id = window.setInterval(() => void tick(), 30_000);
        return () => {
            window.clearInterval(id);
        };
    }, [userId]);

    return null;
}
