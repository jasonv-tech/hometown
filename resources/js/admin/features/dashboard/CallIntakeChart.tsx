import type { ReactElement } from 'react';
import * as React from 'react';
import { Chart } from '@/lib/Chart';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/admin/lib/api-client';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { Skeleton } from '@/admin/ui/skeleton';
import { useChartColors } from '@/admin/lib/useChartColors';

interface Series {
    name: string;
    data: number[];
}

interface Payload {
    labels: string[];
    series: Series[];
    totals: { call_intake: number; appointments: number };
}

type RangeOption = 7 | 14 | 30 | 60;

const RANGES: { value: RangeOption; label: string }[] = [
    { value: 7, label: '7D' },
    { value: 14, label: '14D' },
    { value: 30, label: '30D' },
    { value: 60, label: '60D' },
];

export function CallIntakeChart(): ReactElement {
    const [range, setRange] = React.useState<RangeOption>(14);
    const colors = useChartColors();

    const { data, isLoading } = useQuery<Payload>({
        queryKey: ['analytics', 'call-intake', range],
        queryFn: async () => {
            const res = await api.get<Payload>('/dashboard/v2/api/analytics/call-intake', { params: { days: range } });
            return res.data;
        },
        refetchInterval: 60_000,
        staleTime: 30_000,
    });

    const option = React.useMemo(() => {
        if (!data) return {};
        return {
            grid: { top: 24, right: 24, bottom: 40, left: 44 },
            tooltip: {
                trigger: 'axis',
                backgroundColor: colors.surface,
                borderColor: colors.border,
                borderWidth: 1,
                textStyle: { color: colors.fg, fontSize: 12 },
                axisPointer: { type: 'shadow' },
            },
            legend: { bottom: 0, textStyle: { color: colors.fgMuted }, icon: 'circle' },
            xAxis: {
                type: 'category',
                data: data.labels,
                axisLine: { lineStyle: { color: colors.border } },
                axisLabel: { color: colors.fgMuted, fontSize: 11 },
                axisTick: { show: false },
            },
            yAxis: {
                type: 'value',
                // Bookings are counted whole: no 0.2 of a booking on the axis.
                minInterval: 1,
                splitLine: { lineStyle: { color: colors.borderSoft, type: 'dashed' } },
                axisLabel: { color: colors.fgMuted, fontSize: 11 },
            },
            // Two bars a day, calls beside all bookings: a smoothed line drew bookings between days.
            series: data.series.map((s, i) => ({
                name: s.name,
                data: s.data,
                type: 'bar',
                barMaxWidth: 12,
                barGap: '20%',
                itemStyle: { color: i === 0 ? 'hsl(222 90% 56%)' : 'hsl(152 69% 38%)', borderRadius: [2, 2, 0, 0] },
            })),
        };
    }, [data, colors]);

    return (
        <Card>
            <CardHeader>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle>Bookings from calls</CardTitle>
                        <CardDescription>
                            {data
                                ? `${String(data.totals.call_intake)} of ${String(data.totals.appointments)} ${data.totals.appointments === 1 ? 'booking' : 'bookings'} in the last ${String(range)} days came from a call`
                                : 'Updates every minute'}
                        </CardDescription>
                    </div>
                    <SegmentedControl
                        aria-label="Range"
                        value={String(range)}
                        onChange={(v) => {
                            setRange(Number(v) as RangeOption);
                        }}
                        options={RANGES.map((r) => ({ value: String(r.value), label: r.label }))}
                    />
                </div>
            </CardHeader>
            <CardContent>
                {isLoading || !data ? (
                    <Skeleton className="h-64 w-full" />
                ) : (
                    <Chart option={option} style={{ height: 280 }} notMerge lazyUpdate />
                )}
            </CardContent>
        </Card>
    );
}
