import { useState } from 'react';
import { firstError, type Json } from '@/components/security/usePasswordConfirm';
import type { RequestRow } from './types';
import { useJson } from './use-json';

export type Status = 'all' | 'ok' | 'error';

interface LogPage {
    rows: RequestRow[];
    next: number | null;
}

const readPage = (body: Json): LogPage => ({
    rows: Array.isArray(body['data']) ? (body['data'] as RequestRow[]) : [],
    next: typeof body['next'] === 'number' ? body['next'] : null,
});

function logsUrl(environment: string, status: Status, requestId: string): string {
    const query = new URLSearchParams({ environment });
    if (status !== 'all') query.set('status', status);
    if (requestId !== '') query.set('request_id', requestId);
    return `/portal/api/developer/logs?${query.toString()}`;
}

interface Older {
    url: string;
    page: LogPage;
    error: string | null;
}

/** Pages older than the first, kept for the URL they were loaded for. */
function useOlder(
    url: string,
    firstNext: number | null,
): { kept: RequestRow[]; next: number | null; error: string | null; more: () => void } {
    const [older, setOlder] = useState<Older | null>(null);
    const mine = older?.url === url ? older : null;
    const kept = mine === null ? [] : mine.page.rows;
    const next = mine === null ? firstNext : mine.page.next;

    const more = (): void => {
        if (next === null) return;
        void fetch(`${url}&before=${String(next)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        }).then(async (res) => {
            const body = (await res.json().catch(() => ({}))) as Json;
            const page = readPage(body);
            setOlder({
                url,
                page: { rows: [...kept, ...page.rows], next: page.next },
                error: res.ok ? null : firstError(body),
            });
        });
    };

    return { kept, next, error: mine === null ? null : mine.error, more };
}

/** The newest calls for the filters, and older pages appended as they are asked for. */
export function useLogs(
    environment: string,
    status: Status,
    requestId: string,
): { rows: RequestRow[] | null; next: number | null; error: string | null; more: () => void } {
    const url = logsUrl(environment, status, requestId);
    const first = useJson(url, readPage);
    const older = useOlder(url, first.data === null ? null : first.data.next);

    return {
        rows: first.data === null ? null : [...first.data.rows, ...older.kept],
        next: older.next,
        error: first.error ?? older.error,
        more: older.more,
    };
}
