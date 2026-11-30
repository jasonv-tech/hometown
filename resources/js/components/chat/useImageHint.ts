import { useCallback, useEffect, useState } from 'react';
import type { ChatMessage } from '@/hooks/chat/types';

const DISMISSED_AT = 'homie_hint_dismissed_at';
/** A dismissed hint stays away this long. */
const DISMISS_COOLDOWN_MS = 30 * 1000;

function coolingDown(): boolean {
    const dismissedAt = parseInt(sessionStorage.getItem(DISMISSED_AT) || '0', 10);
    return Boolean(dismissedAt) && Date.now() - dismissedAt < DISMISS_COOLDOWN_MS;
}

export interface ImageHint {
    showImageHint: boolean;
    closingHint: boolean;
    dismissImageHint: () => void;
}

/**
 * The "send a photo" nudge on an empty conversation: it shows after a moment, comes back every 20 seconds once its
 * cooldown is over, and fades out when the conversation starts.
 */
export function useImageHint(messages: ChatMessage[], active = true): ImageHint {
    const [wanted, setWanted] = useState(false);
    const [closing, setClosing] = useState(false);
    const started = messages.length > 0;

    useEffect(() => {
        if (!active || started || coolingDown()) return;
        const first = setTimeout(() => {
            setWanted(true);
        }, 2500);
        const again = setInterval(() => {
            if (!coolingDown()) setWanted(true);
        }, 20 * 1000);
        return () => {
            clearTimeout(first);
            clearInterval(again);
        };
    }, [active, started]);

    useEffect(() => {
        if (!started || !wanted) return;
        const fade = setTimeout(() => {
            setClosing(true);
        }, 0);
        const gone = setTimeout(() => {
            setWanted(false);
            setClosing(false);
            sessionStorage.setItem(DISMISSED_AT, Date.now().toString());
        }, 400);
        return () => {
            clearTimeout(fade);
            clearTimeout(gone);
        };
    }, [started, wanted]);

    const dismissImageHint = useCallback(() => {
        setWanted(false);
        sessionStorage.setItem(DISMISSED_AT, Date.now().toString());
    }, []);

    return { showImageHint: active && wanted && (!started || closing), closingHint: closing, dismissImageHint };
}
