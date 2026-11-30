import type { ReactElement } from 'react';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { cn } from '@/admin/lib/cn';
import { formatAgo, formatRelative } from '@/admin/lib/formatters';
import {
    HEALTH_CONFIG,
    StatusDot,
    formatMs,
    formatPercent,
    formatUsd,
    type CachePerformance,
    type FallbackEntry,
    type ModelStatus,
} from './health';

function ModelCard({ m }: { m: ModelStatus }): ReactElement {
    const cfg = HEALTH_CONFIG[m.status];
    return (
        <div className="flex flex-col gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-4">
            <div className="flex items-center gap-2">
                <StatusDot status={m.status} />
                {/* The name wraps rather than cut: it is what the card is about. */}
                <span className="min-w-0 flex-1 text-sm leading-snug font-medium text-[hsl(var(--v2-fg))]">
                    {m.feature}
                </span>
                <Badge tone={cfg.tone}>{cfg.label}</Badge>
            </div>
            <div className="grid grid-cols-4 gap-2 text-center">
                <div>
                    <p className="text-[11px] tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Calls</p>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                        {m.calls.toLocaleString('en-US')}
                        {m.failed > 0 ? (
                            <span className="block text-xs font-medium text-[hsl(var(--v2-destructive-fg))]">
                                {m.failed.toLocaleString('en-US')} failed
                            </span>
                        ) : null}
                    </p>
                </div>
                <div>
                    <p className="text-[11px] tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Typical time</p>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                        {formatMs(m.latency_ms)}
                    </p>
                </div>
                <div>
                    <p className="text-[11px] tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Cost</p>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                        {formatUsd(m.cost_usd)}
                    </p>
                </div>
                <div>
                    <p className="text-[11px] tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Last call</p>
                    <p
                        className="truncate text-sm text-[hsl(var(--v2-fg))] tabular-nums"
                        title={m.last_called_at ? formatRelative(m.last_called_at) : undefined}
                    >
                        {m.last_called_at ? formatAgo(m.last_called_at) : '—'}
                    </p>
                </div>
            </div>
        </div>
    );
}

export function ModelsGrid({ models }: { models: ModelStatus[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Calls by purpose</CardTitle>
                <CardDescription>Last 24 hours. Degraded above 5% failed calls, down above 50%.</CardDescription>
            </CardHeader>
            <CardContent>
                {models.length === 0 ? (
                    <EmptyState
                        title="No calls recorded in the last 24 hours"
                        description="Every call to the model leaves a row. None has in the last day."
                    />
                ) : (
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                        {models.map((m) => (
                            <ModelCard key={m.purpose} m={m} />
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export function FallbackLog({ entries }: { entries: FallbackEntry[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Recent failures</CardTitle>
                <CardDescription>
                    The last 20 calls that failed. If one matters, send its reference to your developer.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {entries.length === 0 ? (
                    <EmptyState title="No failed calls" description="No call to the model has failed." />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-[hsl(var(--v2-border))] text-left text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                                    <th className="pr-4 pb-2">When</th>
                                    <th className="pr-4 pb-2">Model</th>
                                    <th className="pr-4 pb-2">Error</th>
                                    <th className="pb-2">Reference</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[hsl(var(--v2-border))]">
                                {entries.map((entry) => (
                                    <tr key={entry.id}>
                                        <td className="py-2 pr-4 whitespace-nowrap text-[hsl(var(--v2-fg-muted))] tabular-nums">
                                            {formatRelative(entry.timestamp)}
                                        </td>
                                        <td className="py-2 pr-4 font-medium text-[hsl(var(--v2-fg))]">
                                            {entry.model}
                                        </td>
                                        <td className="max-w-xs truncate py-2 pr-4 text-[hsl(var(--v2-destructive-fg))]">
                                            {entry.error}
                                        </td>
                                        <td className="py-2 font-mono text-xs text-[hsl(var(--v2-fg-subtle))]">
                                            {entry.request_id ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function usageColor(percent: number): string {
    if (percent > 90) return 'bg-[hsl(var(--v2-destructive))]';
    return percent > 70 ? 'bg-[hsl(var(--v2-warning))]' : 'bg-[hsl(var(--v2-success))]';
}

/** Memory in use: only for an app cache, which does not exist yet. */
function MemoryUse({ cache }: { cache: CachePerformance }): ReactElement {
    const usagePercent = (cache.memory_usage_mb / cache.memory_limit_mb) * 100;
    return (
        <div className="flex flex-col gap-1">
            <p className="text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Memory</p>
            <p className="text-2xl font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                {cache.memory_usage_mb.toFixed(1)} MB
            </p>
            <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-[hsl(var(--v2-surface-2))]">
                <div
                    className={cn('h-full rounded-full transition-all', usageColor(usagePercent))}
                    style={{ width: `${String(Math.min(usagePercent, 100))}%` }}
                />
            </div>
            <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                {usagePercent.toFixed(0)}% of {cache.memory_limit_mb} MB
            </p>
        </div>
    );
}

function CachedKeys({ cache }: { cache: CachePerformance }): ReactElement {
    return (
        <div className="sm:col-span-2">
            <p className="mb-2 text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Most cached, by purpose
            </p>
            {cache.top_cached_keys.length === 0 ? (
                <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No cached tokens in the last 24 hours.</p>
            ) : (
                <ul className="divide-y divide-[hsl(var(--v2-border))]">
                    {cache.top_cached_keys.map((ck) => (
                        <li key={ck.key} className="flex flex-wrap items-center gap-x-3 gap-y-1 py-1.5 text-sm">
                            <span className="min-w-[8rem] flex-1 text-sm text-[hsl(var(--v2-fg))]">{ck.label}</span>
                            <Badge tone="info">{ck.hits.toLocaleString()} tokens</Badge>
                            <span className="w-24 shrink-0 text-right text-xs text-[hsl(var(--v2-fg-subtle))]">
                                {formatRelative(ck.last_hit_at)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export function CacheSection({ cache }: { cache: CachePerformance }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Cached prompts</CardTitle>
                <CardDescription>
                    Last 24 hours. Prompt tokens the provider served from its cache, billed at a lower price.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="flex flex-col gap-1">
                        <p className="text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                            Cached
                        </p>
                        <p className="text-2xl font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                            {formatPercent(cache.hit_rate)}
                        </p>
                        <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                            {cache.total_hits.toLocaleString()} cached / {cache.total_misses.toLocaleString()} uncached
                            tokens
                        </p>
                    </div>
                    {cache.memory_limit_mb > 0 ? <MemoryUse cache={cache} /> : null}
                    <CachedKeys cache={cache} />
                </div>
            </CardContent>
        </Card>
    );
}
