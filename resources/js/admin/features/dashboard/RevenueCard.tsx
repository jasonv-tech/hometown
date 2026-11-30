import { useMemo, useState, type ReactElement } from 'react';
import { useChartColors } from '@/admin/lib/useChartColors';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { Chart } from '@/lib/Chart';
import { money, shortDay, type Stats } from './dashboardData';

type Range = 7 | 30 | 90;
type Day = Stats['revenue_by_day'][number];

/** "$2.5k", not "$3k" twice: the ticks fall on halves of a thousand. */
function axisDollars(v: number): string {
    const dollars = v / 100;
    return dollars >= 1000
        ? `$${(dollars / 1000).toFixed(dollars % 1000 === 0 ? 0 : 1)}k`
        : `$${String(Math.round(dollars))}`;
}

function optionFor(days: Day[], colors: ReturnType<typeof useChartColors>) {
    return {
        grid: { left: 40, right: 16, top: 24, bottom: 32 },
        xAxis: {
            type: 'category',
            data: days.map((d) => shortDay(d.date)),
            axisLine: { lineStyle: { color: colors.border } },
            axisLabel: { color: colors.fgMuted, fontSize: 11 },
        },
        yAxis: {
            type: 'value',
            axisLine: { show: false },
            splitLine: { lineStyle: { color: colors.borderSoft } },
            axisLabel: { color: colors.fgMuted, fontSize: 11, formatter: axisDollars },
        },
        tooltip: {
            trigger: 'axis',
            backgroundColor: colors.surface,
            borderColor: colors.border,
            textStyle: { color: colors.fg },
            formatter: (params: { name: string; value: number }[]) => {
                const p = params[0];
                return p ? `<div style="font-weight:600">${p.name}</div><div>${money(p.value)}</div>` : '';
            },
        },
        // A bar a day, the days with nothing at zero: a smoothed line drew amounts between days that nobody earned.
        series: [
            {
                type: 'bar',
                barMaxWidth: 18,
                data: days.map((d) => d.revenue_cents),
                itemStyle: { color: colors.primary, borderRadius: [3, 3, 0, 0] },
            },
        ],
    };
}

/** Jobs finished with no price are still jobs finished: the card above counts them. */
function NothingPriced({ finished }: { finished: number }): ReactElement {
    if (finished === 0) {
        return (
            <EmptyState
                title="No jobs finished in these days"
                description="When a pro marks a job done, its price shows up here."
            />
        );
    }
    return (
        <EmptyState
            title={`${String(finished)} ${finished === 1 ? 'job' : 'jobs'} finished, with no price yet`}
            description={
                finished === 1
                    ? 'The pro hasn’t added what they charged. It shows here once they do.'
                    : 'The pros haven’t added what they charged. It shows here once they do.'
            }
        />
    );
}

export function RevenueCard({ revenueByDay }: { revenueByDay: Day[] }): ReactElement {
    const colors = useChartColors();
    const [range, setRange] = useState<Range>(30);
    const days = useMemo(() => revenueByDay.slice(-Math.min(range, revenueByDay.length)), [revenueByDay, range]);
    const finished = days.reduce((sum, d) => sum + d.completed_count, 0);

    return (
        <Card className="mt-6">
            <CardHeader className="flex flex-col items-start justify-between gap-3 sm:flex-row sm:gap-4">
                <div>
                    <CardTitle>Work done</CardTitle>
                    <CardDescription>The price of the jobs finished each day, last {range} days</CardDescription>
                </div>
                <SegmentedControl
                    aria-label="Range"
                    value={String(range)}
                    onChange={(v) => {
                        setRange(Number(v) as Range);
                    }}
                    options={[7, 30, 90].map((r) => ({ value: String(r), label: `${String(r)} days` }))}
                />
            </CardHeader>
            <CardContent>
                {days.every((d) => d.revenue_cents === 0) ? (
                    <NothingPriced finished={finished} />
                ) : (
                    <Chart option={optionFor(days, colors)} style={{ height: 260 }} notMerge lazyUpdate />
                )}
            </CardContent>
        </Card>
    );
}
