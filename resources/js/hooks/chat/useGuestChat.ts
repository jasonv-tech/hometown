import {
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
    type Dispatch,
    type KeyboardEvent,
    type RefObject,
    type SetStateAction,
} from 'react';
import { plainGuestReply, type PlainOutcome } from './guestPlain';
import { streamGuestReply } from './guestStream';
import { useEnterToSend } from './useEnterToSend';
import { assistantNote, type AuthReason, type ChatMessage } from './types';

export interface UseGuestChatOptions {
    onRequireAuth?: (reason: AuthReason, summaryText: string) => void;
    onAccountBlocked?: () => void;
    onImageLimitReached?: () => void;
}

export interface GuestChat {
    messages: ChatMessage[];
    inputMessage: string;
    setInputMessage: (text: string) => void;
    isLoading: boolean;
    isAITyping: boolean;
    sessionId: string;
    messageCount: number;
    showSavePrompt: boolean;
    setShowSavePrompt: (show: boolean) => void;
    sendMessage: (imagesToSend?: File[]) => Promise<void>;
    handleKeyPress: (e: KeyboardEvent) => void;
    messagesEndRef: RefObject<HTMLDivElement>;
    messagesContainerRef: RefObject<HTMLDivElement>;
    hasMessages: boolean;
}

/** After this many answers the visitor is asked to save the conversation. */
const ANSWERS_BEFORE_SAVE_PROMPT = 3;

function getGuestSessionId(): string {
    let storedId = localStorage.getItem('wf_guest_session_id');
    if (!storedId) {
        storedId = `guest_${String(Date.now())}_${Math.random().toString(36).substring(7)}`;
        localStorage.setItem('wf_guest_session_id', storedId);
    }
    return storedId;
}

function seoMessage(): string {
    return new URLSearchParams(window.location.search).get('msg')?.trim() ?? '';
}

/**
 * The message an SEO page put in the link (?msg=...) waits in the box and goes out on the visitor's first touch of
 * the page. Scrapers open those links by the thousand and never touch anything; sending on load paid for a model call
 * on every one of them.
 */
function useSendSeoMessageOnFirstTouch(): void {
    const seoMsgSentRef = useRef(false);
    useEffect(() => {
        if (seoMsgSentRef.current || !seoMessage()) return;
        const listening = new AbortController();
        let pressSend: ReturnType<typeof setTimeout> | undefined;
        const onFirstTouch = (event: Event): void => {
            if (!event.isTrusted || seoMsgSentRef.current) return;
            seoMsgSentRef.current = true;
            listening.abort();
            // Touching the box or its send button means they are taking it from here.
            if (event.target instanceof Element && event.target.closest('textarea, input, [data-seo-send]')) return;
            pressSend = setTimeout(() => {
                document.querySelector<HTMLButtonElement>('[data-seo-send]')?.click();
            }, 300);
        };
        for (const name of ['pointerdown', 'pointermove', 'keydown', 'touchstart', 'wheel']) {
            window.addEventListener(name, onFirstTouch, { passive: true, signal: listening.signal });
        }
        return () => {
            listening.abort();
            clearTimeout(pressSend);
        };
    }, []);
}

/**
 * Scroll the conversation, never the page. scrollIntoView walks up to the nearest *scrollable* ancestor. More in
 * docs/internal/audit/useChat.ts.md.
 */
function useScrollToBottom(): {
    messagesEndRef: RefObject<HTMLDivElement>;
    messagesContainerRef: RefObject<HTMLDivElement>;
    scrollToBottom: () => void;
} {
    const messagesEndRef = useRef<HTMLDivElement>(null);
    const messagesContainerRef = useRef<HTMLDivElement>(null);
    const scrollToBottom = useCallback(() => {
        const el = messagesContainerRef.current;
        if (el) {
            el.scrollTop = el.scrollHeight;
            return;
        }
        // No container wired up: 'nearest' still refuses to move anything that is already on screen.
        messagesEndRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }, []);

    return { messagesEndRef, messagesContainerRef, scrollToBottom };
}

function sentByVisitor(content: string, images: File[]): ChatMessage {
    return {
        id: Date.now(),
        content,
        role: 'user',
        created_at: new Date().toISOString(),
        images: images.length > 0 ? images.map((f) => ({ name: f.name, preview: URL.createObjectURL(f) })) : undefined,
    };
}

/** What an answer does to the conversation: the save prompt after a few, sign-in, or a limit reached. */
function useAnswers(
    { onRequireAuth, onAccountBlocked, onImageLimitReached }: UseGuestChatOptions,
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>,
    counter: [number, Dispatch<SetStateAction<number>>],
    setShowSavePrompt: Dispatch<SetStateAction<boolean>>,
): { countAnswer: () => void; applyPlain: (outcome: PlainOutcome) => void } {
    const [messageCount, setMessageCount] = counter;
    const countAnswer = useCallback(() => {
        setMessageCount((prev) => prev + 1);
        if (messageCount + 1 >= ANSWERS_BEFORE_SAVE_PROMPT) setShowSavePrompt(true);
    }, [messageCount, setMessageCount, setShowSavePrompt]);

    const applyPlain = useCallback(
        (outcome: PlainOutcome) => {
            if (outcome.kind === 'blocked') onAccountBlocked?.();
            if (outcome.kind === 'imageLimit') onImageLimitReached?.();
            if (outcome.kind === 'auth') {
                setMessages((prev) => [...prev, assistantNote(outcome.content)]);
                setTimeout(() => onRequireAuth?.(outcome.reason, outcome.content), 1500);
            }
            if (outcome.kind === 'say') {
                setMessages((prev) => [...prev, assistantNote(outcome.content)]);
                if (outcome.countsAsAnswer) countAnswer();
            }
        },
        [countAnswer, setMessages, onAccountBlocked, onImageLimitReached, onRequireAuth],
    );

    return { countAnswer, applyPlain };
}

export function useGuestChat(options: UseGuestChatOptions = {}): GuestChat {
    const { onRequireAuth } = options;

    const [messages, setMessages] = useState<ChatMessage[]>([]);
    const [inputMessage, setInputMessage] = useState(seoMessage);
    const [isLoading, setIsLoading] = useState(false);
    const [isAITyping, setIsAITyping] = useState(false);
    const [messageCount, setMessageCount] = useState(0);
    const [showSavePrompt, setShowSavePrompt] = useState(false);
    const sessionId = useMemo(() => getGuestSessionId(), []);
    const { messagesEndRef, messagesContainerRef, scrollToBottom } = useScrollToBottom();

    useEffect(() => {
        scrollToBottom();
    }, [messages, isAITyping, scrollToBottom]);
    useSendSeoMessageOnFirstTouch();

    const { countAnswer, applyPlain } = useAnswers(
        options,
        setMessages,
        [messageCount, setMessageCount],
        setShowSavePrompt,
    );

    const sendMessage = useCallback(
        async (imagesToSend: File[] = []) => {
            const messageText = inputMessage;
            if ((!messageText.trim() && imagesToSend.length === 0) || isLoading) return;

            localStorage.setItem('wf_guest_needs_migration', '1');
            setInputMessage('');
            setIsLoading(true);
            setMessages((prev) => [...prev, sentByVisitor(messageText, imagesToSend)]);
            setIsAITyping(true);

            const turn = { message: messageText, images: imagesToSend, sessionId, history: messages };
            const target = { setMessages, setIsAITyping, onRequireAuth };
            const streamed = await streamGuestReply(turn, target, (counts) => {
                if (counts) countAnswer();
            });
            if (!streamed) applyPlain(await plainGuestReply(turn));
            setIsLoading(false);
            setIsAITyping(false);
        },
        [inputMessage, isLoading, messages, sessionId, onRequireAuth, countAnswer, applyPlain],
    );

    const handleKeyPress = useEnterToSend(sendMessage);

    return {
        messages,
        inputMessage,
        setInputMessage,
        isLoading,
        isAITyping,
        sessionId,
        messageCount,
        showSavePrompt,
        setShowSavePrompt,
        sendMessage,
        handleKeyPress,
        messagesEndRef,
        messagesContainerRef,
        hasMessages: messages.length > 0,
    };
}
