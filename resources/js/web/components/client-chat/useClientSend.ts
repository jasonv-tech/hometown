import { useCallback, useState, type Dispatch, type SetStateAction } from 'react';
import { readJson } from '@/lib/json';
import { postTurn, streamTurn } from './streamTurn';
import type { TimeSlot } from '@/hooks/chat/types';
import { cardsAfterTurn, type Message, type SendReply, type ThreadLite } from './types';
import type { ClientThread } from './useClientThread';

/** Whatever happens, sending ends after this long, so a stuck stream cannot lock the box for good. */
const SENDING_WATCHDOG_MS = 90_000;
const TURN_FAILED = 'Sorry, something went wrong on our end. Please pick a time again or try once more in a moment.';

function note(id: string, role: string, content: string, userId: number | null = null): Message {
    return { id, user_id: userId, role, content, created_at: new Date().toISOString() };
}

/** A conversation the first message just created, for the top of the list. */
function freshThread(id: number, from: ThreadLite, firstMessage: string): ThreadLite {
    const now = new Date().toISOString();
    return {
        id,
        is_ai_chat: from.is_ai_chat,
        appointment_id: null,
        chat_name: from.is_ai_chat ? 'Homie' : from.chat_name,
        chat_type: from.is_ai_chat ? 'ai' : 'contractor',
        updated_at: now,
        last_message: firstMessage,
        last_message_at: now,
        appointment: null,
    };
}

/** The assistant's answer streamed into the thread; a failed turn gives the time picker back. */
function useStreamedTurn(
    { setMessages, setCards, scrollToBottom }: ClientThread,
    setAiThinking: (thinking: boolean) => void,
): (threadId: number, text: string, priorTimes: TimeSlot[] | null) => Promise<void> {
    return useCallback(
        async (threadId: number, text: string, priorTimes: TimeSlot[] | null) => {
            const aiId = `ai-${String(Date.now())}`;
            let added = false;
            // A failed turn (or a broken stream) gives the time picker back, so a slot that errors never leaves nothing.
            const restoreTimes = (): void => {
                if (priorTimes) setCards((prev) => ({ ...prev, proposedTimes: priorTimes }));
            };
            try {
                await streamTurn(threadId, text, {
                    onText: (content) => {
                        setAiThinking(false);
                        if (added) setMessages((prev) => prev.map((m) => (m.id === aiId ? { ...m, content } : m)));
                        else setMessages((prev) => [...prev, note(aiId, 'assistant', content)]);
                        added = true;
                        scrollToBottom();
                    },
                    onDone: (reply) => {
                        setCards((prev) => cardsAfterTurn(prev, reply));
                    },
                    onFailed: () => {
                        restoreTimes();
                        setMessages((prev) => [...prev, note(`err-${String(Date.now())}`, 'assistant', TURN_FAILED)]);
                    },
                });
            } catch {
                restoreTimes();
            }
        },
        [setCards, setMessages, scrollToBottom, setAiThinking],
    );
}

/** A new thread or photos: the plain endpoint, then the saved message, the answer and the thread's new id. */
function usePostedTurn(
    { setActiveThread, setMessages, setCards, scrollToBottom }: ClientThread,
    setThreads: Dispatch<SetStateAction<ThreadLite[]>>,
): (from: ThreadLite, text: string, images: File[], optimisticId: string) => Promise<void> {
    return useCallback(
        async (from: ThreadLite, text: string, images: File[], optimisticId: string) => {
            const res = await postTurn(from.id || 'new', text, images).catch(() => null);
            if (!res?.ok) return;
            const data = await readJson<SendReply>(res);
            const newId = data.chat_id;
            if (newId && newId !== from.id) {
                setActiveThread((prev) => (prev ? { ...prev, id: newId } : prev));
                // The new thread in the address bar and at the top of the list: shareable and visible at once.
                window.history.replaceState(null, '', `/portal/chat/${String(newId)}`);
                setThreads((prev) =>
                    prev.some((t) => t.id === newId) ? prev : [freshThread(newId, from, text), ...prev],
                );
            }
            const saved = data.message;
            if (saved) {
                setMessages((prev) => [
                    ...prev.filter((m) => String(m.id) !== optimisticId),
                    {
                        id: saved.id,
                        user_id: saved.user_id,
                        role: 'user',
                        content: saved.content,
                        created_at: saved.created_at ?? new Date().toISOString(),
                        ...(data.attachments ? { attachments: data.attachments } : {}),
                    },
                ]);
            }
            const answer = data.ai_response;
            if (answer) {
                setMessages((prev) => [...prev, note(`ai-${String(Date.now())}`, 'assistant', answer)]);
                setTimeout(scrollToBottom, 30);
            }
            setCards((prev) => cardsAfterTurn(prev, data));
        },
        [setActiveThread, setThreads, setMessages, setCards, scrollToBottom],
    );
}

export interface ClientSend {
    composer: string;
    setComposer: (text: string) => void;
    pendingImages: File[];
    setPendingImages: Dispatch<SetStateAction<File[]>>;
    sending: boolean;
    aiThinking: boolean;
    send: (override?: string) => Promise<void>;
}

/** Sends the customer's message: streamed when the assistant answers in an existing thread, as a form otherwise. */
export function useClientSend(
    thread: ClientThread,
    userId: number | undefined,
    setThreads: Dispatch<SetStateAction<ThreadLite[]>>,
): ClientSend {
    const [composer, setComposer] = useState('');
    const [pendingImages, setPendingImages] = useState<File[]>([]);
    const [sending, setSending] = useState(false);
    const [aiThinking, setAiThinking] = useState(false);
    const { activeThread, setMessages, cards, setCards, scrollToBottom } = thread;

    const streamed = useStreamedTurn(thread, setAiThinking);
    const posted = usePostedTurn(thread, setThreads);

    const endSending = useCallback(() => {
        setSending(false);
        setAiThinking(false);
    }, []);

    // The stream needs an existing thread and takes no photos; the rest goes through the plain endpoint.
    const deliver = useCallback(
        async (turn: {
            from: ThreadLite;
            text: string;
            images: File[];
            optimisticId: string;
            priorTimes: TimeSlot[] | null;
        }) => {
            const { from, text, images } = turn;
            if (from.is_ai_chat) setAiThinking(true);
            if (from.is_ai_chat && from.id > 0 && images.length === 0) await streamed(from.id, text, turn.priorTimes);
            else await posted(from, text, images, turn.optimisticId);
        },
        [streamed, posted],
    );

    const send = useCallback(
        async (override?: string) => {
            // A click handler may pass its event through; only a string is a message.
            const messageText = (typeof override === 'string' ? override : composer).trim();
            if (!activeThread || sending || (!messageText && pendingImages.length === 0)) return;
            setSending(true);
            const watchdog = window.setTimeout(endSending, SENDING_WATCHDOG_MS);
            // The last turn's cards go; the new answer brings back the ones that still apply. More in
            // docs/internal/audit/ClientChat.tsx.md.
            const priorTimes = cards.proposedTimes;
            setCards((prev) => ({ ...prev, proposedTimes: null, infoRequest: null, infoNudge: null }));
            const optimisticId = `tmp-${String(Date.now())}`;
            setMessages((prev) => [...prev, note(optimisticId, 'user', messageText, userId ?? 0)]);
            if (!override) setComposer('');
            const images = pendingImages;
            setPendingImages([]);
            setTimeout(scrollToBottom, 30);

            await deliver({ from: activeThread, text: messageText, images, optimisticId, priorTimes });
            endSending();
            window.clearTimeout(watchdog);
        },
        [
            activeThread,
            composer,
            pendingImages,
            sending,
            userId,
            cards.proposedTimes,
            setCards,
            setMessages,
            scrollToBottom,
            deliver,
            endSending,
        ],
    );

    return { composer, setComposer, pendingImages, setPendingImages, sending, aiThinking, send };
}
