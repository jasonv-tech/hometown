import { useCallback, useMemo, useState, type Dispatch, type KeyboardEvent, type SetStateAction } from 'react';
import {
    changeRequestFor,
    earlyAvailabilityFrom,
    factsFrom,
    type ConfirmedFacts,
    type EarlyAvailability,
} from './portalFacts';
import { fetchThread } from './portalRequests';
import { NO_SCHEDULING, type ChatMessage, type ChatThread } from './types';
import { useOpenThreadOnArrival, type OnMigrated } from './useOpenThreadOnArrival';
import { useEnterToSend } from './useEnterToSend';
import { usePortalPolling } from './usePortalPolling';
import { usePortalScroll, type PortalScroll } from './usePortalScroll';
import { usePortalSend, type SendProgress } from './usePortalSend';
import { useScheduling, type Scheduling } from './useScheduling';

interface PortalAddress {
    is_default?: boolean | number;
    zipcode?: string;
    city?: string;
    state?: string;
}

export interface UsePortalChatOptions {
    user: { id: number; active_profile?: string; addresses?: PortalAddress[] } | null;
    initialChats?: ChatThread[];
    onMigrated?: OnMigrated;
}

export interface PortalChat extends Omit<PortalScroll, 'markOpened'>, Omit<Scheduling, 'absorb'>, SendProgress {
    currentChat: ChatThread | null;
    setCurrentChat: Dispatch<SetStateAction<ChatThread | null>>;
    chats: ChatThread[];
    setChats: Dispatch<SetStateAction<ChatThread[]>>;
    messages: ChatMessage[];
    inputMessage: string;
    setInputMessage: Dispatch<SetStateAction<string>>;
    hasInputInteraction: boolean;
    setHasInputInteraction: Dispatch<SetStateAction<boolean>>;
    confirmedFacts: ConfirmedFacts;
    earlyAvailability: EarlyAvailability | null;
    isContractor: boolean;
    isMobile: boolean;
    userData: { zipcode: string | null; town: string | null; state: string | null } | null;
    canUploadImages: boolean;
    sendMessage: (overrideMessage?: string | null, imagesToSend?: File[]) => Promise<void>;
    handleKeyPress: (e: KeyboardEvent) => void;
    loadMessages: (chatId: number | string, chatData?: ChatThread | null) => Promise<void>;
    startNewChat: () => void;
    handleEditFact: (factType: string) => void;
}

/** The customer's default address, for the autocomplete. */
function homeOf(user: UsePortalChatOptions['user']): PortalChat['userData'] {
    const home = user?.addresses?.find((addr) => addr.is_default === 1 || addr.is_default === true);
    if (!home) return null;

    return { zipcode: home.zipcode || null, town: home.city || null, state: home.state || null };
}

/** The thread as the list knew it, with what the server says about it now. */
function mergedThread(
    fresh: ChatThread,
    known: ChatThread | null,
    appointmentId: number | null | undefined,
): ChatThread {
    const chat = { ...fresh };
    const appointment = known?.appointment_id || appointmentId;
    if (appointment) chat.appointment_id = appointment;
    if (known?.chat_name) chat.chat_name = known.chat_name;
    if (known?.chat_type) chat.chat_type = known.chat_type;

    return chat;
}

/** Opens a thread: its messages, the thread itself, and where its booking stands. */
function useThreadLoader(
    setMessages: Dispatch<SetStateAction<ChatMessage[]>>,
    setCurrentChat: Dispatch<SetStateAction<ChatThread | null>>,
    absorb: Scheduling['absorb'],
    markOpened: PortalScroll['markOpened'],
): PortalChat['loadMessages'] {
    return useCallback(
        async (chatId: number | string, chatData: ChatThread | null = null) => {
            const data = await fetchThread(chatId).catch(() => null);
            if (!data) return;
            setMessages(data.messages);
            markOpened(data.messages.length);
            setCurrentChat(mergedThread(data.chat, chatData, data.appointment_id));
            absorb(data, chatId, 'load');
        },
        [setMessages, setCurrentChat, absorb, markOpened],
    );
}

export function usePortalChat({ user, initialChats = [], onMigrated }: UsePortalChatOptions): PortalChat {
    const [currentChat, setCurrentChat] = useState<ChatThread | null>(null);
    const [chats, setChats] = useState<ChatThread[]>(initialChats);
    const [messages, setMessages] = useState<ChatMessage[]>([]);
    const [inputMessage, setInputMessage] = useState('');
    const [hasInputInteraction, setHasInputInteraction] = useState(false);
    const [isContractor, setIsContractor] = useState(user?.active_profile === 'contractor');

    const { absorb, ...scheduling } = useScheduling({ initialChats, setCurrentChat, setChats });
    const { setScheduling } = scheduling;
    const { markOpened, ...scroll } = usePortalScroll(messages.length);
    const confirmedFacts = useMemo(() => factsFrom(messages), [messages]);
    const earlyAvailability = useMemo(() => earlyAvailabilityFrom(messages), [messages]);
    const userData = useMemo(() => homeOf(user), [user]);

    const loadMessages = useThreadLoader(setMessages, setCurrentChat, absorb, markOpened);

    const [progress, send] = usePortalSend({
        userId: user?.id,
        currentChat,
        setCurrentChat,
        setChats,
        setMessages,
        absorb,
        loadMessages,
    });
    const { isLoading } = progress;

    const sendMessage = useCallback(
        async (overrideMessage: string | null = null, imagesToSend: File[] = []) => {
            const messageText = overrideMessage || inputMessage;
            if ((!messageText.trim() && imagesToSend.length === 0) || isLoading) return;
            setHasInputInteraction(true);
            if (!overrideMessage) setInputMessage('');
            setScheduling((prev) => ({ ...prev, proposed_times: null }));
            await send(messageText, imagesToSend);
        },
        [inputMessage, isLoading, setScheduling, send],
    );

    const handleKeyPress = useEnterToSend(sendMessage);

    const startNewChat = useCallback(() => {
        setCurrentChat(null);
        setMessages([]);
        setInputMessage('');
        setHasInputInteraction(false);
        setScheduling(NO_SCHEDULING);
    }, [setScheduling]);

    const handleEditFact = useCallback((factType: string) => {
        setInputMessage(changeRequestFor(factType));
    }, []);

    usePortalPolling({ chatId: currentChat?.id, setChats, setIsContractor, setMessages, absorb });
    useOpenThreadOnArrival(loadMessages, chats, currentChat, onMigrated);

    return {
        ...scroll,
        ...scheduling,
        currentChat,
        setCurrentChat,
        chats,
        setChats,
        messages,
        inputMessage,
        setInputMessage,
        ...progress,
        hasInputInteraction,
        setHasInputInteraction,
        confirmedFacts,
        earlyAvailability,
        isContractor,
        isMobile: typeof window !== 'undefined' && window.innerWidth < 1024,
        userData,
        canUploadImages: currentChat?.is_ai_chat !== false,
        sendMessage,
        handleKeyPress,
        loadMessages,
        startNewChat,
        handleEditFact,
    };
}
