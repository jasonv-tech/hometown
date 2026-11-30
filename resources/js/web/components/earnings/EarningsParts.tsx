import { useMemo, type ReactElement } from 'react';
import { DollarSign, TrendingUp, Hash } from 'lucide-react';
import { motion } from 'framer-motion';
import type { EChartsOption } from 'echarts';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import EmptyState from '@/components/ui/EmptyState';
import { fadeIn } from '@/lib/motion';
import { formatDate } from '@/lib/formatters';
import { useChartColors } from '@/lib/useChartColors';

export interface SeriesPoint {
    date: string;
    earned: number;
}
/** unpriced: finished with no price yet, counted in the jobs and not in the money. */
export interface ServiceRow {
    title: string;
    revenue: number;
    jobs: number;
    unpriced: number;
}
/** avgPerJob: over the jobs with a price, null with none; the home page averages the same way. */
export interface Totals {
    earned: number;
    jobsCompleted: number;
    avgPerJob: number | null;
    unpricedJobs: number;
}

export const currency = (n: number, c = 'USD'): string =>
    n.toLocaleString('en-US', { style: 'currency', currency: c, maximumFractionDigits: 0 });

const unpricedLine = (n: number): string | undefined =>
    n > 0 ? `${String(n)} finished ${n === 1 ? 'job has' : 'jobs have'} no price yet` : undefined;

/** The daily bars, in the portal's colors. */
export function useSeriesOption(series: SeriesPoint[]): EChartsOption {
    const colors = useChartColors();
    const tooltip = useMemo(
        () => ({ backgroundColor: colors.card, borderColor: colors.border, textStyle: { color: colors.foreground } }),
        [colors],
    );

    return useMemo(
        () => ({
            grid: { left: 8, right: 8, top: 16, bottom: 24, containLabel: true },
            // "Sep 14", as Reports and every date in the portal read.
            xAxis: {
                type: 'category',
                data: series.map((p) => formatDate(p.date, { month: 'short', day: 'numeric' })),
                axisLabel: { fontSize: 11, color: colors.muted },
                axisLine: { lineStyle: { color: colors.border } },
            },
            yAxis: {
                type: 'value',
                axisLabel: { formatter: (v: number) => `$${String(v)}`, fontSize: 11, color: colors.muted },
                splitLine: { lineStyle: { type: 'dashed', color: colors.border } },
            },
            tooltip: { ...tooltip, trigger: 'axis', valueFormatter: (v) => currency(Number(v)) },
            series: [
                {
                    type: 'bar',
                    data: series.map((p) => p.earned),
                    itemStyle: { borderRadius: [6, 6, 0, 0], color: colors.primary },
                },
            ],
        }),
        [series, colors, tooltip],
    );
}

export function EarningsKpis({ totals }: { totals: Totals }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 max-sm:[&>*:last-child:nth-child(odd)]:col-span-2"
        >
            <KpiStatCard
                label="Work done"
                value={currency(totals.earned)}
                sub={unpricedLine(totals.unpricedJobs)}
                icon={DollarSign}
                accentColor="emerald"
            />
            <KpiStatCard label="Jobs done" value={String(totals.jobsCompleted)} icon={Hash} accentColor="indigo" />
            <KpiStatCard
                label="Average per job"
                value={totals.avgPerJob !== null ? currency(totals.avgPerJob) : 'No price yet'}
                icon={TrendingUp}
                accentColor="sky"
            />
        </motion.div>
    );
}

function ServiceLine({ s }: { s: ServiceRow }): ReactElement {
    return (
        <li className="flex items-center justify-between gap-4 px-6 py-4">
            <div className="min-w-0">
                <p className="truncate text-sm font-medium text-foreground">{s.title}</p>
                <p className="text-xs text-muted-foreground">
                    {s.jobs} {s.jobs === 1 ? 'job' : 'jobs'}
                    {s.unpriced > 0 && s.unpriced < s.jobs ? ` · ${String(s.unpriced)} with no price yet` : null}
                </p>
            </div>
            {/* Every job in it finished with no price yet: not $0 of work. */}
            {s.unpriced === s.jobs ? (
                <p className="shrink-0 text-sm text-muted-foreground">No price yet</p>
            ) : (
                <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">{currency(s.revenue)}</p>
            )}
        </li>
    );
}

export function ByService({ byService }: { byService: ServiceRow[] }): ReactElement {
    return (
        <Card className="mt-6 shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">By service</CardTitle>
                <CardDescription>For the period you picked above</CardDescription>
            </CardHeader>
            <CardContent className="p-0">
                {byService.length === 0 ? (
                    <div className="p-4 sm:p-6">
                        <EmptyState
                            icon={<Hash className="h-6 w-6" />}
                            title="No finished jobs in this period"
                            description="Each job you finish shows here under its service."
                        />
                    </div>
                ) : (
                    <ul className="divide-y divide-border">
                        {byService.map((s) => (
                            <ServiceLine key={s.title} s={s} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
