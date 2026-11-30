import { useMemo } from 'react';
import type { EChartsOption } from 'echarts';
import { formatDate } from '@/lib/formatters';
import { ratingChartOption } from '@/lib/ratingChart';
import { useChartColors } from '@/lib/useChartColors';
import { currency, stateLabel, type JobsByStatus, type RatingPoint, type RevenuePoint } from './analyticsData';

/** The three charts of the page, in the theme's colors. */
export function useReportCharts(
    revenueSeries: RevenuePoint[],
    jobsByStatus: JobsByStatus,
    ratingTrend: RatingPoint[],
): { revenueOption: EChartsOption; statusOption: EChartsOption; ratingOption: EChartsOption } {
    const colors = useChartColors();
    const tooltip = useMemo(
        () => ({ backgroundColor: colors.card, borderColor: colors.border, textStyle: { color: colors.foreground } }),
        [colors],
    );

    const revenueOption: EChartsOption = useMemo(
        () => ({
            // Room on the right for the last day's date, which a phone cut to "Sep 2".
            grid: { left: 8, right: 24, top: 16, bottom: 24, containLabel: true },
            xAxis: {
                type: 'category',
                // "Sep 14", as every date in the portal reads.
                data: revenueSeries.map((p) => formatDate(p.date, { month: 'short', day: 'numeric' })),
                axisLine: { lineStyle: { color: colors.border } },
                axisLabel: { fontSize: 11, color: colors.muted },
            },
            yAxis: {
                type: 'value',
                // Whole dollars on the axis: a small total drew $0.2 steps.
                minInterval: 1,
                axisLine: { show: false },
                splitLine: { lineStyle: { color: colors.border, type: 'dashed' } },
                axisLabel: { fontSize: 11, color: colors.muted, formatter: (v: number) => currency(v) },
            },
            tooltip: { ...tooltip, trigger: 'axis', valueFormatter: (v) => currency(Number(v)) },
            // A bar a day, the empty days at zero: a smoothed line drew work between days when none was done.
            series: [
                {
                    type: 'bar',
                    barMaxWidth: 18,
                    data: revenueSeries.map((p) => p.total),
                    itemStyle: { color: colors.primary, borderRadius: [3, 3, 0, 0] },
                },
            ],
        }),
        [revenueSeries, colors, tooltip],
    );

    const statusOption: EChartsOption = useMemo(() => {
        const labels = Object.keys(jobsByStatus);
        const values = labels.map((k) => jobsByStatus[k] ?? 0);
        return {
            grid: { left: 8, right: 8, top: 16, bottom: 24, containLabel: true },
            xAxis: {
                type: 'category',
                data: labels.map((l) => stateLabel(l)),
                axisLabel: { fontSize: 11, color: colors.muted },
                axisLine: { lineStyle: { color: colors.border } },
            },
            yAxis: {
                type: 'value',
                minInterval: 1,
                axisLine: { show: false },
                axisLabel: { color: colors.muted },
                splitLine: { lineStyle: { type: 'dashed', color: colors.border } },
            },
            tooltip: { ...tooltip, trigger: 'axis' },
            series: [{ type: 'bar', data: values, itemStyle: { borderRadius: [6, 6, 0, 0], color: colors.primary } }],
        };
    }, [jobsByStatus, colors, tooltip]);

    // Every day of the period, as the work chart has them: the rating days alone, evenly spaced, drew
    // a trend in time that was not there. Points only: a line between two days in a row, and none
    // across the empty ones, read as a trend in one place and not in the rest.
    const ratingDays = useMemo(
        () => (revenueSeries.length > 0 ? revenueSeries.map((p) => p.date) : ratingTrend.map((p) => p.date)),
        [revenueSeries, ratingTrend],
    );
    const ratingOption: EChartsOption = useMemo(
        () => ratingChartOption(ratingDays, ratingTrend, colors, tooltip),
        [ratingDays, ratingTrend, colors, tooltip],
    );

    return { revenueOption, statusOption, ratingOption };
}
