import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Activity, Brain, Clock, Database, DollarSign, Zap, ChevronDown } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { StatCard } from '@/admin/patterns/stat-card';
import {
    DownAlert,
    FallbackAlert,
    MissingPricesAlert,
    formatMs,
    formatPercent,
    formatUsd,
    type AiHealthProps,
    type KpiMetrics,
} from '@/admin/features/ai-health/health';
import { CacheSection, FallbackLog, ModelsGrid } from '@/admin/features/ai-health/Sections';

/** Red when more than 1 in 50 failed, as the alert below reads the last ten minutes. */
function callsTone(kpi: KpiMetrics): 'neutral' | 'destructive' | 'success' {
    if (kpi.calls_24h === 0) return 'neutral';
    return kpi.failed_24h / kpi.calls_24h > 0.02 ? 'destructive' : 'success';
}

function KpiRow({ kpi }: { kpi: KpiMetrics }): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            <StatCard
                label="Models in use"
                value={kpi.models_active}
                icon={Brain}
                tone="primary"
                hint="Last 24 hours"
            />
            <StatCard
                label="Response time, typical / slow (1 in 20)"
                value={`${formatMs(kpi.ttfb_p50_ms)} / ${formatMs(kpi.ttfb_p95_ms)}`}
                icon={Clock}
                tone="info"
                hint="Half of calls answer within the first; 1 in 20 takes longer than the second"
            />
            <StatCard
                label="Cost, last 24 hours"
                value={formatUsd(kpi.cost_24h_usd)}
                icon={DollarSign}
                tone="neutral"
                hint={`${formatUsd(kpi.cost_today_usd)} since midnight, ${formatUsd(kpi.cost_month_usd)} this month`}
            />
            <StatCard
                label="Billed at the cached rate"
                value={formatPercent(kpi.cache_hit_rate)}
                icon={Database}
                tone="success"
                hint="Text the model has already read is billed at a lower price"
            />
            <StatCard
                label="Answered by the backup model"
                value={formatPercent(kpi.fallback_rate)}
                icon={Zap}
                tone={kpi.fallback_rate > 0.02 ? 'destructive' : 'success'}
                hint="When OpenAI doesn’t answer, DeepSeek does. Its cost isn’t counted here."
            />
            <StatCard
                label="Calls, last 24 hours"
                value={kpi.calls_24h.toLocaleString('en-US')}
                icon={Activity}
                // Red when more than 1 in 50 failed, as the alert below reads the last ten minutes.
                tone={callsTone(kpi)}
                hint={kpi.failed_24h === 0 ? 'None failed' : `${kpi.failed_24h.toLocaleString('en-US')} failed`}
            />
        </div>
    );
}

export default function AiHealthIndex({
    kpi,
    models,
    fallback_log,
    cache,
    missing_prices,
}: AiHealthProps): ReactElement {
    return (
        <>
            <Head title="AI health" />
            <Shell breadcrumbs={[{ label: 'AI health' }]} title="AI health">
                <KpiRow kpi={kpi} />

                {/* Failure and missing-price alerts */}
                <div className="mt-4 flex flex-col gap-4">
                    <FallbackAlert calls={kpi.calls_10m} failed={kpi.failed_10m} />
                    <DownAlert models={models} />
                    <MissingPricesAlert models={missing_prices} />
                </div>

                {/* Models grid */}
                <div className="mt-6">
                    <ModelsGrid models={models} />
                </div>

                <div className="mt-6">
                    <FallbackLog entries={fallback_log} />
                </div>

                {/* What a developer reads; the owner rarely needs it, so it waits behind one line. */}
                <details className="group mt-6 rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))]">
                    <summary className="flex min-h-11 cursor-pointer list-none items-center justify-between px-4 text-sm font-medium text-[hsl(var(--v2-fg))] [&::-webkit-details-marker]:hidden">
                        Technical details
                        <ChevronDown
                            className="size-4 text-[hsl(var(--v2-fg-muted))] transition-transform group-open:rotate-180"
                            aria-hidden="true"
                        />
                    </summary>
                    <div className="border-t border-[hsl(var(--v2-border))] p-4">
                        <CacheSection cache={cache} />
                    </div>
                </details>
            </Shell>
        </>
    );
}
