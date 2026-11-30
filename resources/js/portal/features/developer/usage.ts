import type { EChartsOption } from 'echarts';

/** One row of the usage series: a day, a route and a key. */
export interface UsageRow {
    day: string;
    route: string;
    key: string | null;
    key_name: string | null;
    requests: number;
    errors: number;
    credits: number;
}

export interface KeyTotal {
    key: string;
    name: string;
    requests: number;
    errors: number;
    credits: number;
}

/** The days of the range, so a day without calls still shows as zero. */
function daysBetween(from: string, to: string): string[] {
    const days: string[] = [];
    for (let d = new Date(`${from}T00:00:00Z`); d <= new Date(`${to}T00:00:00Z`); d.setUTCDate(d.getUTCDate() + 1)) {
        days.push(d.toISOString().slice(0, 10));
    }
    return days;
}

/** The logo's gold first, then ink and two grays: the routes of one chart never need more. */
const ROUTE_COLORS = ['#E2B93B', '#171717', '#8C8C8C', '#C8C8C8'];
const INK = '#171717';
const MUTED = '#5C5C5C';
const RULE = '#EAEAEA';

/** A stacked bar per day, one series per route, in the site's colors and type, days written the reader's way. */
export function chartOption(rows: UsageRow[], from: string, to: string, locale: string): EChartsOption {
    const days = daysBetween(from, to);
    const routes = [...new Set(rows.map((r) => r.route))].sort();
    const day = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', timeZone: 'UTC' });
    return {
        color: ROUTE_COLORS,
        textStyle: { fontFamily: '"IBM Plex Sans", system-ui, sans-serif', color: INK },
        tooltip: { trigger: 'axis', borderColor: RULE, textStyle: { color: INK, fontSize: 12 } },
        legend: {
            bottom: 0,
            type: 'scroll',
            icon: 'roundRect',
            itemWidth: 10,
            itemHeight: 10,
            textStyle: { color: MUTED },
        },
        grid: { left: 40, right: 16, top: 16, bottom: 48 },
        xAxis: {
            type: 'category',
            data: days.map((d) => day.format(new Date(`${d}T00:00:00Z`))),
            axisLine: { lineStyle: { color: RULE } },
            axisTick: { show: false },
            axisLabel: { color: MUTED },
        },
        yAxis: {
            type: 'value',
            minInterval: 1,
            splitLine: { lineStyle: { color: RULE } },
            axisLabel: { color: MUTED },
        },
        series: routes.map((route) => ({
            name: route,
            type: 'bar' as const,
            stack: 'calls',
            data: days.map((day) =>
                rows.filter((r) => r.day === day && r.route === route).reduce((n, r) => n + r.requests, 0),
            ),
        })),
    };
}

export function totalsByKey(rows: UsageRow[]): KeyTotal[] {
    const totals = new Map<string, KeyTotal>();
    for (const row of rows) {
        const id = row.key ?? '';
        const total = totals.get(id) ?? { key: id, name: row.key_name ?? id, requests: 0, errors: 0, credits: 0 };
        total.requests += row.requests;
        total.errors += row.errors;
        total.credits += row.credits;
        totals.set(id, total);
    }
    return [...totals.values()].sort((a, b) => b.requests - a.requests);
}
