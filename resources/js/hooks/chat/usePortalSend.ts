import { useCallback, useState, type Dispatch, type SetStateAction } from 'react';
import { readJson } from '@/lib/json';
import { fetchChatList, postPortalMessage, refusalText } from './portalRequests';
import { assistantNote, type ChatMessage, type ChatThread, type PortalSendReply } from './types';
import type { Scheduling } from './useScheduling';
import { useReplyTimers, type ReplyTimers } from './useReplyTimers';

const SLOW_REPLY =
    "I'm taking longer than expected to respond. This might be due to high demand. Please try sending your message again, or refresh the page if the issue persists.";

export interface PortalSendState {
    userId: number | undefined;
    currentChat: ChatThread | null;
    setCurrentChat: Dispatch<SetStateAction<ChatThread | null>>;
    setChats: Dispatch<SetStateAction<ChatThread[]>>;
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>;
    absorb: Scheduling['absorb'];
    loadMessages: (chatId: number | string) => Promise<void>;
}

/** Where a message stands while it goes out: sending, the assistant writing, a slow answer, photos uploading. */
export interface SendProgress {
    isLoading: boolean;
    isAITyping: boolean;
    aiTimeoutWarning: boolean;
    isUploading: boolean;
    uploadProgress: number;
}

interface Setters {
    setIsLoading: Dispatch<SetStateAction<boolean>>;
    setIsAITyping: Dispatch<SetStateAction<boolean>>;
    setAiTimeoutWarning: Dispatch<SetStateAction<boolean>>;
    setIsUploading: Dispatch<SetStateAction<boolean>>;
    setUploadProgress: Dispatch<SetStateAction<number>>;
}

function useSendProgress(): [SendProgress, Setters] {
    const [isLoading, setIsLoading] = useState(false);
    const [isAITyping, setIsAITyping] = useState(false);
    const [aiTimeoutWarning, setAiTimeoutWarning] = useState(false);
    const [isUploading, setIsUploading] = useState(false);
    const [uploadProgress, setUploadProgress] = useState(0);

    return [
        { isLoading, isAITyping, aiTimeoutWarning, isUploading, uploadProgress },
        { setIsLoading, setIsAITyping, setAiTimeoutWarning, setIsUploading, setUploadProgress },
    ];
}

function sentByCustomer(content: string, userId: number | undefined, images: File[]): ChatMessage {
    return {
        id: Date.now(),
        content: content || '[Image]',
        user_id: userId,
        created_at: new Date().toISOString(),
        attachments: images.map((img, i) => ({
            id: Date.now() + i,
            url: URL.createObjectURL(img),
            thumbnail_url: URL.createObjectURL(img),
            original_name: img.name,
        })),
    };
}

/** The assistant is writing: say so, warn when it is slow, and give up with a note after the hard limit. */
function useAssistantWait(
    timers: ReplyTimers,
    { setIsAITyping, setAiTimeoutWarning, setIsLoading }: Setters,
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>,
): () => void {
    return useCallback(() => {
        setIsAITyping(true);
        setAiTimeoutWarning(false);
        timers.start(
            () => {
                setAiTimeoutWarning(true);
            },
            () => {
                setIsAITyping(false);
                setAiTimeoutWarning(false);
                setIsLoading(false);
                setMessages((prev) => [
                    ...prev,
                    assistantNote(SLOW_REPLY, 1, { ai_result: { action: 'timeout', error_type: 'hard_timeout' } }),
                ]);
            },
        );
    }, [timers, setIsAITyping, setAiTimeoutWarning, setIsLoading, setMessages]);
}

/** Sends one message into the open thread (or a new one) and brings the thread, the booking and the list up to date. */
export function usePortalSend(s: PortalSendState): [SendProgress, (text: string, images: File[]) => Promise<void>] {
    const timers = useReplyTimers();
    const [progress, setters] = useSendProgress();
    const { currentChat, setMessages } = s;
    const { setIsAITyping, setAiTimeoutWarning, setIsLoading, setIsUploading, setUploadProgress } = setters;

    const waitForAssistant = useAssistantWait(timers, setters, setMessages);

    const post = useCallback(
        async (text: string, images: File[]): Promise<Response> => {
            const isAiChat = currentChat?.is_ai_chat !== false;
            if (isAiChat) waitForAssistant();
            if (images.length > 0) {
                setIsUploading(true);
                setUploadProgress(0);
            }
            const response = await postPortalMessage(currentChat?.id || 'new', text, isAiChat, images);
            setIsUploading(false);

            return response;
        },
        [currentChat, waitForAssistant, setIsUploading, setUploadProgress],
    );

    const refresh = useCallback(
        async (reply: PortalSendReply) => {
            const chatIdToLoad = reply.chat_id ?? currentChat?.id;
            s.absorb(reply, chatIdToLoad, 'send');
            if (!chatIdToLoad) return;
            await s.loadMessages(chatIdToLoad);
            if (!currentChat) s.setCurrentChat({ id: chatIdToLoad });
            const list = await fetchChatList();
            if (list) s.setChats(list.chats ?? []);
        },
        [currentChat, s],
    );

    const send = useCallback(
        async (text: string, images: File[]) => {
            setIsLoading(true);
            setMessages((prev) => [...prev, sentByCustomer(text, s.userId, images)]);
            timers.stop();
            try {
                const response = await post(text, images);
                if (response.ok) {
                    await refresh(await readJson<PortalSendReply>(response));
                } else {
                    const refusal = await refusalText(response);
                    setMessages((prev) => [...prev, assistantNote(refusal, 2)]);
                }
            } catch {
                // A dropped connection leaves the message on screen; the thread refresh shows whether it arrived.
            } finally {
                timers.stop();
                setIsUploading(false);
                setIsLoading(false);
                setIsAITyping(false);
                setAiTimeoutWarning(false);
            }
        },
        [
            timers,
            post,
            refresh,
            s.userId,
            setIsLoading,
            setMessages,
            setIsAITyping,
            setAiTimeoutWarning,
            setIsUploading,
        ],
    );

    return [progress, send];
}
