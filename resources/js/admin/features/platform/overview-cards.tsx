import * as React from 'react';
import { Activity, Coins, DollarSign, Gauge, Receipt, TrendingUp } from 'lucide-react';
import { StatCard } from '@/admin/patterns/stat-card';
import { Badge } from '@/admin/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import {
    count,
    dollars,
    revenueText,
    seconds,
    shortDate,
    STAGES,
    type Day,
    type Grant,
    type Stage,
    type Totals,
} from './types';

/** Revenue less model cost, in dollars: only what came in dollars counts, other currencies are shown apart. */
const margin = (totals: Totals): string => {
    const usd = (totals.revenue['USD'] ?? 0) * 10_000 - totals.cost_live_micro - totals.cost_test_micro;
    return dollars(usd);
};

export function OverviewStats({ totals, days }: { totals: Totals; days: number }): React.ReactElement {
    const cost = totals.cost_live_micro + totals.cost_test_micro;
    return (
        <div className="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard
                label="Revenue"
                value={revenueText(totals.revenue)}
                icon={Receipt}
                tone="primary"
                hint={`Paid in the last ${String(days)} days`}
            />
            <StatCard
                label="Model cost"
                value={dollars(cost)}
                icon={DollarSign}
                tone="neutral"
                hint={`${dollars(totals.cost_test_micro)} of it on test keys`}
            />
            <StatCard
                label="Margin"
                value={margin(totals)}
                icon={TrendingUp}
                tone="neutral"
                hint="Dollar revenue less model cost"
            />
            <StatCard
                label="Credits"
                value={count(totals.credits_sold)}
                icon={Coins}
                tone="neutral"
                hint={`sold · ${count(totals.credits_given)} given`}
            />
            <StatCard
                label="Live calls"
                value={count(totals.live_calls)}
                icon={Activity}
                tone="neutral"
                hint={`${count(totals.test_calls)} test ${totals.test_calls === 1 ? 'call' : 'calls'}`}
            />
            <StatCard
                label="Time per estimate"
                value={seconds(totals.p95_ms)}
                icon={Gauge}
                tone={totals.p95_ms !== null && totals.p95_ms > 2500 ? 'warning' : 'neutral'}
                hint={'95% answer within this · target 2.5\u00a0s'}
            />
        </div>
    );
}

/** How many accounts are at each step, from opened to paying. */
export function FunnelCard({ stages }: { stages: Partial<Record<Stage, number>> }): React.ReactElement {
    const order: Stage[] = ['opened', 'testing', 'live', 'paying'];
    return (
        <Card className="mb-5">
            <CardHeader>
                <CardTitle>Accounts by stage</CardTitle>
            </CardHeader>
            <CardContent>
                <ol className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {order.map((stage) => (
                        <li
                            key={stage}
                            className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] px-3 py-2.5"
                        >
                            <Badge tone={STAGES[stage].tone}>{STAGES[stage].label}</Badge>
                            <p className="mt-2 text-xl font-semibold text-[hsl(var(--v2-fg))] tabular-nums">
                                {count(stages[stage] ?? 0)}
                            </p>
                        </li>
                    ))}
                </ol>
            </CardContent>
        </Card>
    );
}

const shortDay = (day: string): string =>
    new Date(`${day}T12:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });

/** Live calls a day as bars; test calls are counted in the line above them, not drawn. */
export function DailyCalls({ series }: { series: Day[] }): React.ReactElement {
    const busiest = Math.max(1, ...series.map((d) => d.calls));
    const live = series.reduce((sum, d) => sum + d.calls, 0);
    const test = series.reduce((sum, d) => sum + d.test_calls, 0);
    const first = series[0];
    const last = series.at(-1);

    return (
        <Card className="mb-5">
            <CardHeader className="gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-3">
                <CardTitle>Live calls a day</CardTitle>
                <span className="text-xs text-[hsl(var(--v2-fg-muted))] tabular-nums">
                    {live === 0 ? 'No live calls yet' : `Busiest day: ${count(busiest)}`} · {count(test)} test{' '}
                    {test === 1 ? 'call' : 'calls'}
                </span>
            </CardHeader>
            <CardContent>
                {live === 0 ? (
                    <p className="flex h-28 items-center justify-center text-sm text-[hsl(var(--v2-fg-muted))]">
                        Live calls show here once an account uses a live key.
                    </p>
                ) : (
                    <>
                        <div
                            className="flex h-28 items-end gap-1"
                            role="img"
                            aria-label={`Live calls a day, ${String(series.length)} days`}
                        >
                            {series.map((d) => (
                                <div
                                    key={d.day}
                                    title={`${shortDay(d.day)}: ${String(d.calls)} live, ${String(d.test_calls)} test, ${String(d.errors)} errors`}
                                    className={
                                        d.calls === 0
                                            ? 'h-0.5 min-w-0 flex-1 rounded bg-[hsl(var(--v2-border))]'
                                            : 'min-w-0 flex-1 rounded-t bg-[hsl(var(--v2-primary))]'
                                    }
                                    style={
                                        d.calls === 0
                                            ? undefined
                                            : { height: `${String(Math.max(4, (d.calls / busiest) * 112))}px` }
                                    }
                                />
                            ))}
                        </div>
                        <div className="mt-1 flex justify-between text-[10px] text-[hsl(var(--v2-fg-muted))] tabular-nums">
                            <span>{first === undefined ? '' : shortDay(first.day)}</span>
                            <span>{last === undefined ? '' : shortDay(last.day)}</span>
                        </div>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

/** The team's last grants: to whom, how many, why and by whom. */
export function GrantsCard({ grants }: { grants: Grant[] }): React.ReactElement {
    return (
        <Card className="mt-5">
            <CardHeader>
                <CardTitle>Credits given by the team</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                {grants.length === 0 ? (
                    <p className="px-5 pb-5 text-sm text-[hsl(var(--v2-fg-muted))]">
                        No credits given from this panel yet.
                    </p>
                ) : (
                    <ul className="divide-y divide-[hsl(var(--v2-border))]">
                        {grants.map((g, i) => (
                            <li
                                key={`${g.at ?? ''}-${String(i)}`}
                                className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-5 py-2.5 text-sm"
                            >
                                <span className="text-[hsl(var(--v2-fg))]">
                                    <span className="font-medium tabular-nums">{count(g.credits)} credits</span> to{' '}
                                    {g.tenant ?? 'a closed account'}
                                    {g.note === null ? '' : `: ${g.note}`}
                                </span>
                                <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                    {g.by ?? 'Hometown'} · {shortDate(g.at)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
