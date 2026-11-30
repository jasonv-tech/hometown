import { useCallback, useEffect, useRef, useState, type RefObject } from 'react';

/** How close to the end, in pixels, still counts as reading the latest message. */
const NEAR_BOTTOM_PX = 120;

export interface PortalScroll {
    messagesEndRef: RefObject<HTMLDivElement>;
    messagesContainerRef: RefObject<HTMLDivElement>;
    isUserNearBottom: boolean;
    pendingNewMessages: number;
    scrollToBottom: (behavior?: ScrollBehavior) => void;
    handleMessagesScroll: () => void;
    jumpToLatest: () => void;
    /** A thread was just opened with this many messages: they count as read, and nothing scrolls. */
    markOpened: (count: number) => void;
}

/**
 * Follows the conversation while the customer is at its end; once they scroll up to read, new messages wait and are
 * counted instead.
 */
export function usePortalScroll(messageCount: number): PortalScroll {
    const messagesEndRef = useRef<HTMLDivElement>(null);
    const messagesContainerRef = useRef<HTMLDivElement>(null);
    const previousCountRef = useRef(0);
    const [isUserNearBottom, setIsUserNearBottom] = useState(true);
    const [readUpTo, setReadUpTo] = useState(0);

    // Same rule as the guest hook: scroll the conversation, not the page.
    const scrollToBottom = useCallback((behavior: ScrollBehavior = 'smooth') => {
        const el = messagesContainerRef.current;
        if (el) {
            el.scrollTo({ top: el.scrollHeight, behavior });
            return;
        }
        messagesEndRef.current?.scrollIntoView({ behavior, block: 'nearest' });
    }, []);

    const handleMessagesScroll = useCallback(() => {
        const el = messagesContainerRef.current;
        const nearBottom = !el || el.scrollHeight - el.scrollTop - el.clientHeight <= NEAR_BOTTOM_PX;
        if (!nearBottom && isUserNearBottom) setReadUpTo(messageCount);
        setIsUserNearBottom(nearBottom);
    }, [isUserNearBottom, messageCount]);

    const jumpToLatest = useCallback(() => {
        scrollToBottom('smooth');
        setIsUserNearBottom(true);
    }, [scrollToBottom]);

    const markOpened = useCallback((count: number) => {
        previousCountRef.current = count;
        setIsUserNearBottom(true);
    }, []);

    useEffect(() => {
        const previous = previousCountRef.current;
        previousCountRef.current = messageCount;
        if (messageCount > previous && isUserNearBottom) scrollToBottom('smooth');
    }, [messageCount, isUserNearBottom, scrollToBottom]);

    return {
        messagesEndRef,
        messagesContainerRef,
        isUserNearBottom,
        pendingNewMessages: isUserNearBottom ? 0 : Math.max(0, messageCount - readUpTo),
        scrollToBottom,
        handleMessagesScroll,
        jumpToLatest,
        markOpened,
    };
}
