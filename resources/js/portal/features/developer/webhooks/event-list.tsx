import React from 'react';
import type { Translate } from '@/portal/copy/use-copy';
import { when, type EventRow } from './types';

/** The events of the last 30 days, newest first; each opens its delivery attempts. */

function outcome(e: EventRow, t: Translate): { label: string; tone: string } {
    if (e.endpoints === 0) {
        return {
            label: t(e.recent ? 'webhooks.outcome.pending' : 'webhooks.outcome.none'),
            tone: 'text-muted-foreground',
        };
    }
    if (e.delivered === e.endpoints) {
        return { label: t('webhooks.outcome.delivered'), tone: 'text-emerald-700 dark:text-emerald-400' };
    }
    if (e.retrying) return { label: t('webhooks.outcome.retrying'), tone: 'text-orange-700 dark:text-amber-400' };
    if (e.delivered > 0) {
        return {
            label: t('webhooks.outcome.partial', { delivered: e.delivered, endpoints: e.endpoints }),
            tone: 'text-orange-700 dark:text-amber-400',
        };
    }
    return {
        label:
            e.last_status === null
                ? t('webhooks.outcome.failed')
                : t('webhooks.outcome.failedWith', { status: e.last_status }),
        tone: 'text-destructive',
    };
}

export function EventList({
    events,
    onOpen,
    t,
    locale,
}: {
    events: EventRow[];
    onOpen: (id: string) => void;
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <ul className="divide-y divide-border">
            {events.map((e) => {
                const result = outcome(e, t);
                return (
                    <li key={e.id}>
                        <button
                            type="button"
                            onClick={() => {
                                onOpen(e.id);
                            }}
                            aria-haspopup="dialog"
                            aria-label={`${e.type}, ${result.label}, ${when(e.created_at, locale)}`}
                            className="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/40 focus-visible:bg-muted/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block truncate font-mono text-sm text-foreground">{e.type}</span>
                                <span className="block truncate font-mono text-xs text-muted-foreground">{e.id}</span>
                                <span className={`mt-0.5 block text-xs font-medium sm:hidden ${result.tone}`}>
                                    {result.label}
                                </span>
                            </span>
                            <span className={`hidden w-44 shrink-0 text-right text-sm sm:block ${result.tone}`}>
                                {result.label}
                            </span>
                            <span className="w-28 shrink-0 text-right text-xs text-muted-foreground tabular-nums">
                                {when(e.created_at, locale)}
                            </span>
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}
