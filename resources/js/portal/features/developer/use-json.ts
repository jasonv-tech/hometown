import { useEffect, useState } from 'react';
import { firstError, type Json } from '@/components/security/usePasswordConfirm';

interface Result<T> {
    url: string;
    data: T | null;
    error: string | null;
}

/**
 * GETs a portal JSON endpoint whenever the URL changes, cancelling the previous call. A result belongs to
 * the URL that asked for it, so a new URL reads as loading until its own answer arrives. Pass a `read`
 * defined outside the component, or every render would ask again.
 */
export function useJson<T>(
    url: string | null,
    read: (body: Json) => T,
): { data: T | null; error: string | null; loading: boolean } {
    const [result, setResult] = useState<Result<T> | null>(null);
    useEffect(() => {
        if (url === null) return;
        const controller = new AbortController();
        fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal })
            .then(async (res) => {
                const body = (await res.json().catch(() => ({}))) as Json;
                setResult(
                    res.ok ? { url, data: read(body), error: null } : { url, data: null, error: firstError(body) },
                );
            })
            .catch(() => {
                // An aborted call has nothing to report; a newer one is on its way.
            });
        return () => {
            controller.abort();
        };
    }, [url, read]);
    const current = result?.url === url ? result : null;
    return { data: current?.data ?? null, error: current?.error ?? null, loading: url !== null && current === null };
}

/** The value once it has stopped changing for the given time, so typing does not call the server per key. */
export function useDebounced<T>(value: T, ms: number): T {
    const [settled, setSettled] = useState(value);
    useEffect(() => {
        const timer = window.setTimeout(() => {
            setSettled(value);
        }, ms);
        return () => {
            window.clearTimeout(timer);
        };
    }, [value, ms]);
    return settled;
}
