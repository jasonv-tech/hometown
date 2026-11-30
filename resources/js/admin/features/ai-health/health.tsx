import type { ReactElement } from 'react';
import { AlertTriangle } from 'lucide-react';
import { cn } from '@/admin/lib/cn';
import { Card } from '@/admin/ui/card';

export type ModelHealth = 'healthy' | 'degraded' | 'down';

/** One purpose (chat turn, scope extractor, moderation...) over the last 24 hours. */
export interface ModelStatus {
    purpose: string;
    feature: string;
    status: ModelHealth;
    calls: number;
    failed: number;
    latency_ms: number;
    cost_usd: number;
    last_called_at: string | null;
}

/** A failed call, with the request that made it. */
export interface FallbackEntry {
    id: string;
    timestamp: string;
    model: string;
    purpose: string;
    error: string;
    request_id: string | null;
}

interface CachedKey {
    key: string;
    label: string;
    hits: number;
    last_hit_at: string;
}

export interface CachePerformance {
    hit_rate: number;
    miss_rate: number;
    total_hits: number;
    total_misses: number;
    memory_usage_mb: number;
    memory_limit_mb: number;
    top_cached_keys: CachedKey[];
}

export interface KpiMetrics {
    models_active: number;
    calls_24h: number;
    failed_24h: number;
    /** Total latency of the call; the name predates the measurement. */
    ttfb_p50_ms: number;
    ttfb_p95_ms: number;
    /** The same 24 hours as the cards. */
    cost_24h_usd: number;
    cost_today_usd: number;
    cost_month_usd: number;
    /** Share of prompt tokens served from the provider's cache. */
    cache_hit_rate: number;
    /** Share of calls answered by DeepSeek. */
    fallback_rate: number;
    /** Share of calls that failed in the last 10 minutes. */
    calls_10m: number;
    failed_10m: number;
}

export interface AiHealthProps {
    kpi: KpiMetrics;
    models: ModelStatus[];
    fallback_log: FallbackEntry[];
    cache: CachePerformance;
    missing_prices: string[];
}

/*  Helpers                                                            */

export const HEALTH_CONFIG: Record<
    ModelHealth,
    { label: string; tone: 'success' | 'warning' | 'destructive'; dot: string }
> = {
    healthy: { label: 'Healthy', tone: 'success', dot: 'bg-[hsl(var(--v2-success))]' },
    degraded: { label: 'Degraded', tone: 'warning', dot: 'bg-[hsl(var(--v2-warning))]' },
    down: { label: 'Down', tone: 'destructive', dot: 'bg-[hsl(var(--v2-destructive))]' },
};

export function StatusDot({ status }: { status: ModelHealth }): ReactElement | null {
    const cfg = HEALTH_CONFIG[status];
    return (
        <span className="relative flex size-2.5">
            <span className={cn('relative inline-flex size-2.5 rounded-full', cfg.dot)} />
        </span>
    );
}

/** Seconds with one decimal, whatever the size: "0.4s" and "2.9s" line up in one column. */
export function formatMs(ms: number): string {
    return `${(ms / 1000).toFixed(1)}s`;
}

export function formatUsd(usd: number): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(usd);
}

export function formatPercent(rate: number): string {
    return `${(rate * 100).toFixed(1)}%`;
}

/*  Sections                                                           */

/** Fewer calls than this in ten minutes are too few to call an outage. */
const ALERT_MIN_CALLS = 5;

export function FallbackAlert({ calls, failed }: { calls: number; failed: number }): ReactElement | null {
    if (calls < ALERT_MIN_CALLS || failed / calls <= 0.02) return null;
    return (
        <Card className="border-[hsl(var(--v2-destructive))] bg-[hsl(var(--v2-destructive-soft))]">
            <div className="flex items-center gap-3 p-5">
                <div className="flex size-10 shrink-0 items-center justify-center rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-destructive))] text-white">
                    <AlertTriangle className="size-5" />
                </div>
                <div>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-destructive-fg))]">
                        High failure rate: {failed} of {calls} {calls === 1 ? 'call' : 'calls'} failed in the last 10
                        minutes
                    </p>
                    <p className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                        The failures are listed below. If one matters, send its reference to your developer.
                    </p>
                </div>
            </div>
        </Card>
    );
}

/** A feature down over the day stays in view: the badge alone was easy to miss. */
export function DownAlert({ models }: { models: ModelStatus[] }): ReactElement | null {
    const down = models.filter((m) => m.status === 'down');
    if (down.length === 0) return null;
    return (
        <Card className="border-[hsl(var(--v2-destructive))] bg-[hsl(var(--v2-destructive-soft))]">
            <div className="flex items-center gap-3 p-5">
                <div className="flex size-10 shrink-0 items-center justify-center rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-destructive))] text-white">
                    <AlertTriangle className="size-5" />
                </div>
                <div className="min-w-0">
                    {down.map((m) => (
                        <p key={m.purpose} className="text-sm font-semibold text-[hsl(var(--v2-destructive-fg))]">
                            {m.feature} is down: {m.failed.toLocaleString('en-US')} of {m.calls.toLocaleString('en-US')}{' '}
                            {m.calls === 1 ? 'call' : 'calls'} failed in the last 24 hours
                        </p>
                    ))}
                    <p className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                        The failures are listed below. If one matters, send its reference to your developer.
                    </p>
                </div>
            </div>
        </Card>
    );
}

export function MissingPricesAlert({ models }: { models: string[] }): ReactElement | null {
    if (models.length === 0) return null;
    return (
        <Card className="border-[hsl(var(--v2-warning))] bg-[hsl(var(--v2-warning-soft))]">
            <div className="flex items-center gap-3 p-5">
                <div className="flex size-10 shrink-0 items-center justify-center rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-warning))] text-white">
                    <AlertTriangle className="size-5" />
                </div>
                <div>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-warning-fg))]">
                        No price for {models.join(', ')}
                    </p>
                    <p className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                        Their calls count as $0 until the model’s price is entered on the server, so the costs here are
                        too low.
                    </p>
                </div>
            </div>
        </Card>
    );
}
