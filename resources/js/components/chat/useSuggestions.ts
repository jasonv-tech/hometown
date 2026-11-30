import { useCallback, useEffect, useRef, useState } from 'react';
import { combinedSuggestions, localSuggestions, type Suggestion } from './autocompleteSuggestions';

const LOCAL_DEBOUNCE_MS = 100;
const AI_DEBOUNCE_MS = 650;

export interface Suggestions {
    suggestions: Suggestion[];
    isLoading: boolean;
    showDropdown: boolean;
    setShowDropdown: (show: boolean) => void;
    /** What the customer typed now: local matches almost at once, the server's after a pause. */
    lookUp: (query: string) => void;
}

/** Suggestions while the first message is being typed; each keystroke cancels the pending lookups. */
export function useSuggestions(enabled: boolean): Suggestions {
    const [suggestions, setSuggestions] = useState<Suggestion[]>([]);
    const [showDropdown, setShowDropdown] = useState(false);
    const [isLoading, setIsLoading] = useState(false);
    const localTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const aiTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const abortRef = useRef<AbortController | null>(null);

    const cancel = useCallback(() => {
        if (localTimerRef.current) clearTimeout(localTimerRef.current);
        if (aiTimerRef.current) clearTimeout(aiTimerRef.current);
    }, []);

    useEffect(
        () => () => {
            cancel();
            abortRef.current?.abort();
        },
        [cancel],
    );

    const lookUp = useCallback(
        (query: string) => {
            cancel();
            if (!enabled || query.length < 2) {
                setSuggestions([]);
                setShowDropdown(false);
                return;
            }
            localTimerRef.current = setTimeout(() => {
                const local = localSuggestions(query, 5);
                if (local.length === 0) return;
                setSuggestions(local);
                setShowDropdown(true);
            }, LOCAL_DEBOUNCE_MS);
            aiTimerRef.current = setTimeout(() => {
                abortRef.current?.abort();
                abortRef.current = new AbortController();
                setIsLoading(true);
                combinedSuggestions(query, abortRef.current.signal)
                    .then((combined) => {
                        setSuggestions(combined);
                        setShowDropdown(combined.length > 0);
                    })
                    .catch(() => undefined)
                    .finally(() => {
                        setIsLoading(false);
                    });
            }, AI_DEBOUNCE_MS);
        },
        [enabled, cancel],
    );

    return { suggestions, isLoading, showDropdown, setShowDropdown, lookUp };
}
