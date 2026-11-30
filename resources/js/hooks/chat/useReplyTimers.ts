import { useCallback, useRef } from 'react';

/** After this long the customer is told the answer is slow. */
const WARN_AFTER_MS = 15000;
/** After this long the wait is given up and the customer is asked to send again. */
const GIVE_UP_AFTER_MS = 45000;

export interface ReplyTimers {
    start: (onSlow: () => void, onGiveUp: () => void) => void;
    stop: () => void;
}

/** The two clocks that run while the assistant writes its answer. */
export function useReplyTimers(): ReplyTimers {
    const slowRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const giveUpRef = useRef<ReturnType<typeof setTimeout> | null>(null);

    const stop = useCallback(() => {
        if (slowRef.current) clearTimeout(slowRef.current);
        if (giveUpRef.current) clearTimeout(giveUpRef.current);
    }, []);

    const start = useCallback(
        (onSlow: () => void, onGiveUp: () => void) => {
            stop();
            slowRef.current = setTimeout(onSlow, WARN_AFTER_MS);
            giveUpRef.current = setTimeout(onGiveUp, GIVE_UP_AFTER_MS);
        },
        [stop],
    );

    return { start, stop };
}
