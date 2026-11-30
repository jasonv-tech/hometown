import { useCallback, useEffect, useRef, useState, type ReactElement } from 'react';
import HometownInfoModal from '@/components/chat/HometownInfoModal';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { usePageProps } from '@/hooks/usePageProps';
import { cn } from '@/lib/utils';
import type { PortalPageProps } from '@/types/user';
import Composer from '@/web/components/client-chat/Composer';
import ThreadList from '@/web/components/client-chat/ThreadList';
import { Conversation, NoThreadOpen, ThreadHeader } from '@/web/components/client-chat/ThreadView';
import type { ThreadLite } from '@/web/components/client-chat/types';
import { useArrival } from '@/web/components/client-chat/useArrival';
import { useClientSend, type ClientSend } from '@/web/components/client-chat/useClientSend';
import { useClientThread, type ClientThread } from '@/web/components/client-chat/useClientThread';

function OpenThread({
    thread,
    sender,
    ownId,
    onHometownClick,
}: {
    thread: ClientThread;
    sender: ClientSend;
    ownId: number;
    onHometownClick: () => void;
}): ReactElement | null {
    const { activeThread, setActiveThread, scrollRef, inputRef, setCards } = thread;
    const { send, sending } = sender;
    if (!activeThread) return null;
    return (
        <>
            <ThreadHeader
                thread={activeThread}
                onBack={() => {
                    setActiveThread(null);
                }}
            />
            <div ref={scrollRef} className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4">
                <Conversation
                    thread={activeThread}
                    messages={thread.messages}
                    loading={thread.loadingMessages}
                    aiThinking={sender.aiThinking}
                    cards={thread.cards}
                    sending={sending}
                    ownId={ownId}
                    onHometownClick={onHometownClick}
                    onSlot={(label) => {
                        setCards((prev) => ({ ...prev, proposedTimes: null }));
                        void send(`Yes, book the appointment for ${label}`);
                    }}
                    onAnswers={(text) => {
                        setCards((prev) => ({ ...prev, infoRequest: null }));
                        void send(text);
                    }}
                />
            </div>
            <Composer sender={sender} inputRef={inputRef} withAssistant={activeThread.is_ai_chat} />
        </>
    );
}

/** The customer's chat: Homie and their pros on the left, the open conversation on the right. */
export default function ClientChat({ user, profileContext }: PortalPageProps): ReactElement {
    const initialThreads = usePageProps<ThreadLite[]>('threads', []);
    const [threads, setThreads] = useState<ThreadLite[]>(initialThreads);
    const [hometownModalOpen, setHometownModalOpen] = useState(false);
    const thread = useClientThread();
    const { activeThread } = thread;
    const sender = useClientSend(thread, user?.id, setThreads);
    const { send, sending } = sender;

    // A ?q= link's text goes out as the first message of the new thread.
    const promptRef = useRef<string | null>(null);
    const firstPrompt = useCallback((prompt: string) => {
        promptRef.current = prompt;
    }, []);
    useArrival(thread, initialThreads, firstPrompt);
    useEffect(() => {
        const prompt = promptRef.current;
        if (!prompt || activeThread?.id !== 0 || sending) return;
        promptRef.current = null;
        void send(prompt);
    }, [activeThread, send, sending]);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-chat"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            fullBleed
        >
            <div className="flex min-h-0 flex-1 flex-col lg:flex-row">
                <ThreadList
                    threads={threads}
                    tab={thread.tab}
                    setTab={thread.setTab}
                    activeId={activeThread?.id}
                    hidden={activeThread !== null}
                    onOpen={(t) => void thread.openThread(t)}
                    onNew={thread.startNewAiChat}
                />
                <section
                    className={cn(
                        'flex min-h-0 min-w-0 flex-1 flex-col bg-background',
                        !activeThread && 'hidden lg:flex',
                    )}
                >
                    {activeThread ? (
                        <OpenThread
                            thread={thread}
                            sender={sender}
                            ownId={user?.id ?? 0}
                            onHometownClick={() => {
                                setHometownModalOpen(true);
                            }}
                        />
                    ) : (
                        <NoThreadOpen />
                    )}
                </section>
            </div>
            <HometownInfoModal
                open={hometownModalOpen}
                onClose={() => {
                    setHometownModalOpen(false);
                }}
            />
        </PageShell>
    );
}
