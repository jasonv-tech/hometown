import { useEffect, useState } from 'react';
import { readJsonOrNull } from '@/lib/json';

/**
 * Loads the dashboard brief (cached on the server for 30 minutes). Null while it
 * loads, so nothing describes the pro's day before the brief does.
 */
export function useDashboardAiSummary(endpoint: string): string | null {
    const [summary, setSummary] = useState<string | null>(null);
    useEffect(() => {
        const controller = new AbortController();
        fetch(endpoint, { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((r) => (r.ok ? readJsonOrNull<{ summary?: string | null }>(r) : null))
            .then((d) => {
                setSummary(d?.summary || UNAVAILABLE);
            })
            .catch(() => {
                if (!controller.signal.aborted) setSummary(UNAVAILABLE);
            });
        return () => {
            controller.abort();
        };
    }, [endpoint]);
    return summary;
}

const UNAVAILABLE = 'The brief is not available right now. Try again in a few minutes.';
