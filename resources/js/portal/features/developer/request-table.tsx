import React from 'react';
import { cn } from '@/lib/utils';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount, formatWhen } from './format';
import type { RequestRow } from './types';

function Row({
    row,
    t,
    locale,
    onOpen,
    compact,
}: {
    row: RequestRow;
    t: Translate;
    locale: string;
    onOpen: ((row: RequestRow) => void) | undefined;
    compact: boolean;
}): React.ReactElement {
    return (
        <tr
            className={cn('border-b border-border last:border-0', onOpen && 'cursor-pointer hover:bg-muted/50')}
            onClick={
                onOpen
                    ? () => {
                          onOpen(row);
                      }
                    : undefined
            }
        >
            <td className="hidden px-4 py-2.5 whitespace-nowrap text-muted-foreground sm:table-cell">
                {formatWhen(row.at, locale)}
            </td>
            <td className="px-4 py-2.5">
                <span className="font-mono text-xs whitespace-nowrap text-foreground">
                    {row.method} {row.route}
                </span>
                {row.environment === 'test' ? (
                    <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">
                        {t('env.test')}
                    </span>
                ) : null}
                <div className="max-w-[14rem] truncate font-mono text-[11px] text-muted-foreground sm:max-w-none">
                    {row.id}
                </div>
                {/* On a phone the time moves under the call, so the table fits without scrolling sideways. */}
                <div className="text-xs text-muted-foreground sm:hidden">{formatWhen(row.at, locale)}</div>
            </td>
            <td className="px-4 py-2.5 whitespace-nowrap">
                <span
                    className={cn(
                        'font-medium tabular-nums',
                        row.status >= 400 ? 'text-destructive' : 'text-foreground',
                    )}
                >
                    {row.status}
                </span>
                {row.error_code === null ? null : (
                    <span className="ml-1.5 font-mono text-xs text-muted-foreground">{row.error_code}</span>
                )}
            </td>
            <td className="hidden px-4 py-2.5 text-right tabular-nums sm:table-cell">
                {formatCount(row.credits, locale)}
            </td>
            <td
                className={cn(
                    'hidden px-4 py-2.5 text-right text-muted-foreground tabular-nums',
                    !compact && 'md:table-cell',
                )}
            >
                {t('requests.ms', { ms: formatCount(row.latency_ms, locale) })}
            </td>
        </tr>
    );
}

/** Calls as a compact table: when, what, how it ended and what it cost. A row opens its detail when it can. */
export function RequestTable({
    rows,
    t,
    locale,
    onOpen,
    compact = false,
}: {
    rows: RequestRow[];
    t: Translate;
    locale: string;
    onOpen?: (row: RequestRow) => void;
    /** For a narrow card: the time each call took is left out. */
    compact?: boolean;
}): React.ReactElement {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b border-border text-left text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        <th className="hidden px-4 py-2.5 font-medium sm:table-cell">{t('requests.when')}</th>
                        <th className="px-4 py-2.5 font-medium">{t('requests.call')}</th>
                        <th className="px-4 py-2.5 font-medium">{t('requests.status')}</th>
                        <th className="hidden px-4 py-2.5 text-right font-medium sm:table-cell">
                            {t('requests.credits')}
                        </th>
                        <th className={cn('hidden px-4 py-2.5 text-right font-medium', !compact && 'md:table-cell')}>
                            {t('requests.latency')}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <Row key={row.id} row={row} t={t} locale={locale} onOpen={onOpen} compact={compact} />
                    ))}
                </tbody>
            </table>
        </div>
    );
}
