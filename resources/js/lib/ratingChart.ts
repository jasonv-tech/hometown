import type { EChartsOption } from 'echarts';
import { BUSINESS_TIME_ZONE, formatDate } from '@/lib/formatters';
import type { ChartColors } from '@/lib/useChartColors';

/** Today where the business is, as "". */
export function businessToday(): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone: BUSINESS_TIME_ZONE }).format(new Date());
}

/** Every day from $first to $last, as "": a day with no ratings keeps its place on the axis. */
export function daysBetween(first: string, last: string): string[] {
    const days: string[] = [];
    for (
        let day = new Date(`${first}T00:00:00Z`);
        day <= new Date(`${last}T00:00:00Z`);
        day.setUTCDate(day.getUTCDate() + 1)
    ) {
        days.push(day.toISOString().slice(0, 10));
    }
    return days;
}

/**
 * Each day's average rating as a point, from one star to five, on every day of the span. A line
 * through the days that had ratings drew a trend across the ones that had none, and an axis from
 * 0 made a 3 look close to a 5. Reports and Reviews draw it the same way.
 */
export function ratingChartOption(
    days: string[],
    points: { date: string; avg: number }[],
    colors: ChartColors,
    tooltip: Record<string, unknown>,
): EChartsOption {
    const byDay = new Map(points.map((p) => [p.date, p.avg]));
    return {
        grid: { left: 8, right: 24, top: 16, bottom: 24, containLabel: true },
        xAxis: {
            type: 'category',
            data: days.map((day) => formatDate(day, { month: 'short', day: 'numeric' })),
            axisLabel: { fontSize: 11, color: colors.muted },
            axisLine: { lineStyle: { color: colors.border } },
        },
        yAxis: {
            type: 'value',
            min: 1,
            max: 5,
            interval: 1,
            axisLabel: { fontSize: 11, color: colors.muted },
            splitLine: { lineStyle: { type: 'dashed', color: colors.border } },
        },
        tooltip: { ...tooltip, trigger: 'axis' },
        series: [
            {
                type: 'scatter',
                symbolSize: 8,
                data: days.map((day) => byDay.get(day) ?? null),
                itemStyle: { color: colors.primary },
            },
        ],
    };
}
