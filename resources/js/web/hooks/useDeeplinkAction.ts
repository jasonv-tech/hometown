import { useEffect, useRef } from 'react';

/**
 * Reads a single query string param on mount; if present, invokes the action callback once with its value. Cleans the
 * param from the URL afterwards so refreshing the page does not re-fire the action. More in
 * docs/internal/audit/useDeeplinkAction.ts.md.
 */
export function useDeeplinkAction(param: string, action: (value: string) => void): void {
    // The latest callback, so the one call on mount uses it without the effect running again for each render.
    const actionRef = useRef(action);
    useEffect(() => {
        actionRef.current = action;
    });

    useEffect(() => {
        if (typeof window === 'undefined') return;
        const url = new URL(window.location.href);
        const value = url.searchParams.get(param);
        if (!value) return;
        actionRef.current(value);
        url.searchParams.delete(param);
        window.history.replaceState(null, '', url.pathname + url.search + url.hash);
    }, [param]);
}
