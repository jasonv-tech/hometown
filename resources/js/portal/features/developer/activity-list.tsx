import React, { useState } from 'react';
import { cn } from '@/lib/utils';
import type { Translate } from '@/portal/copy/use-copy';
import { describeActivity } from './activity-words';
import { formatWhen } from './format';
import type { ActivityItem } from './types';

const KINDS = ['all', 'key', 'account'] as const;
type Kind = (typeof KINDS)[number];

/** What happened to the account and its keys, filterable by kind, with who did it. */
export function ActivityList({
    items,
    t,
    locale,
}: {
    items: ActivityItem[];
    t: Translate;
    locale: string;
}): React.ReactElement {
    const [kind, setKind] = useState<Kind>('all');
    const shown = items.filter((item) => kind === 'all' || item.type.startsWith(`${kind}.`));

    return (
        <div>
            <div
                role="tablist"
                aria-label={t('activity.filter')}
                className="flex gap-1 border-b border-border px-4 py-2"
            >
                {KINDS.map((k) => (
                    <button
                        key={k}
                        type="button"
                        role="tab"
                        aria-selected={kind === k}
                        onClick={() => {
                            setKind(k);
                        }}
                        className={cn(
                            'rounded-md px-2.5 py-1 text-xs font-medium',
                            kind === k ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {t(`activity.kind.${k}`)}
                    </button>
                ))}
            </div>
            {shown.length === 0 ? (
                <p className="px-4 py-6 text-sm text-muted-foreground">{t('activity.empty')}</p>
            ) : (
                <ul className="divide-y divide-border">
                    {shown.map((item, i) => (
                        <li
                            key={`${item.type}-${item.at ?? ''}-${String(i)}`}
                            className="flex items-start justify-between gap-4 px-4 py-2.5 text-sm"
                        >
                            <span className="text-foreground">{describeActivity(item, t)}</span>
                            <span className="shrink-0 text-right text-xs text-muted-foreground">
                                {t(`activity.actor.${item.actor}`)}
                                <br />
                                {formatWhen(item.at, locale)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
