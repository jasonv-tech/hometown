import { useEffect, useMemo, useRef, useState, type ReactElement } from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import { usePageProps } from '@/hooks/usePageProps';
import { cn } from '@/lib/utils';
import type { PortalPageProps } from '@/types/user';
import Composer from '@/web/components/pro-messages/Composer';
import ConversationHeader from '@/web/components/pro-messages/ConversationHeader';
import MessageList from '@/web/components/pro-messages/MessageList';
import ThreadList from '@/web/components/pro-messages/ThreadList';
import { matches, type Thread } from '@/web/components/pro-messages/threads';
import { useConversation } from '@/web/components/pro-messages/useConversation';
import { useThreads, type Threads } from '@/web/components/pro-messages/useThreads';

const sameEmail = (t: Thread, email: string): boolean => t.client?.email?.toLowerCase() === email.toLowerCase();

/**
 * The conversation a link names (?thread= or ?appointment=), or the one with the customer the page came from; never
 * someone else's. With nothing named, a wide screen opens the newest.
 */
function linkedThread(threads: Thread[], wantedEmail: string | null): number | null {
    const params = new URLSearchParams(window.location.search);
    const appointment = params.get('appointment');
    const linked =
        threads.find((t) => String(t.id) === params.get('thread')) ??
        threads.find((t) => appointment !== null && String(t.appointment?.id) === appointment);
    if (linked) return linked.id;
    if (wantedEmail) return threads.find((t) => sameEmail(t, wantedEmail))?.id ?? null;
    return window.matchMedia('(min-width: 768px)').matches ? (threads[0]?.id ?? null) : null;
}

/** One draft per conversation: moving to another one never carries a message over. */
function useDrafts(activeId: number | null) {
    const [drafts, setDrafts] = useState<Record<number, string | undefined>>({});
    return {
        draft: activeId != null ? (drafts[activeId] ?? '') : '',
        setDraft: (value: string) => {
            if (activeId != null) setDrafts((prev) => ({ ...prev, [activeId]: value }));
        },
        clear: (threadId: number) => {
            setDrafts((prev) => ({ ...prev, [threadId]: '' }));
        },
    };
}

function OpenConversation({
    thread,
    list,
    drafts,
    userId,
    onBack,
}: {
    thread: Thread;
    list: Threads;
    drafts: ReturnType<typeof useDrafts>;
    userId: number | undefined;
    onBack: () => void;
}): ReactElement {
    const conversation = useConversation(thread.id, list.setThreads);
    const listRef = useRef<HTMLDivElement>(null);
    useEffect(() => {
        const el = listRef.current;
        if (el) el.scrollTop = el.scrollHeight;
    }, [conversation.messages.length, conversation.loading]);

    const send = (): void => {
        const text = drafts.draft;
        if (!text.trim()) return;
        void list
            .send(thread.id, text, (message) => {
                conversation.append(thread.id, message);
            })
            .then((ok) => {
                if (ok) drafts.clear(thread.id);
            });
    };

    return (
        <>
            <ConversationHeader thread={thread} onBack={onBack} />
            <div
                ref={listRef}
                className="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-muted/20 px-4 py-4 sm:px-6"
            >
                <MessageList
                    thread={thread}
                    messages={conversation.messages}
                    loading={conversation.loading}
                    failed={conversation.failed}
                    userId={userId}
                />
            </div>
            <Composer
                thread={thread}
                draft={drafts.draft}
                setDraft={(value) => {
                    drafts.setDraft(value);
                    list.clearError();
                }}
                sending={list.sendingId === thread.id}
                switching={list.switching}
                error={list.error?.threadId === thread.id ? list.error.text : null}
                onSend={send}
                onHomie={() => void list.setHomie(thread.id, true)}
            />
        </>
    );
}

export default function ContractorMessagesV2({ user, profileContext }: PortalPageProps): ReactElement {
    const list = useThreads();
    const { threads } = list;
    // A customer's "Message" link names them by id; the server gives the email their conversation goes by.
    const wantedEmail = usePageProps<string | null>('wanted-email', null);
    const [activeId, setActiveId] = useState<number | null>(() => linkedThread(threads, wantedEmail));
    const [filter, setFilter] = useState('');
    const drafts = useDrafts(activeId);
    const active = threads.find((t) => t.id === activeId) ?? null;
    const shown = useMemo(
        () => (filter ? threads.filter((t) => matches(t, filter.toLowerCase())) : threads),
        [threads, filter],
    );
    const noConversationWith = wantedEmail && !threads.some((t) => sameEmail(t, wantedEmail)) ? wantedEmail : null;

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-messages"
            fullBleed
            title="Messages"
            subtitle="Your conversations with customers about their jobs."
        >
            <div className="grid min-h-0 flex-1 grid-cols-1 overflow-hidden border-t border-border bg-card md:grid-cols-[320px_1fr]">
                <ThreadList
                    list={list}
                    shown={shown}
                    filter={filter}
                    setFilter={setFilter}
                    activeId={activeId}
                    onOpen={setActiveId}
                    noConversationWith={noConversationWith}
                />
                <section className={cn('flex min-h-0 min-w-0 flex-col', activeId == null ? 'hidden md:flex' : 'flex')}>
                    {active ? (
                        <OpenConversation
                            key={active.id}
                            thread={active}
                            list={list}
                            drafts={drafts}
                            userId={user?.id}
                            onBack={() => {
                                setActiveId(null);
                            }}
                        />
                    ) : (
                        <div className="hidden flex-1 items-center justify-center md:flex">
                            <p className="text-sm text-muted-foreground">Pick a conversation to read it.</p>
                        </div>
                    )}
                </section>
            </div>
        </PageShell>
    );
}
