import { statusLabel } from '@/components/ui/StatusBadge';

/** A day of the period: the price of the jobs finished that day, how many, and how many have no price yet. */
export interface RevenuePoint {
    date: string;
    total: number;
    jobs?: number;
    unpriced?: number;
}
export type JobsByStatus = Record<string, number>;
export interface Funnel {
    scheduled: number;
    in_progress: number;
    completed: number;
    cancelled: number;
}
export interface TopService {
    title: string;
    count: number;
    revenue: number;
}
export interface RatingPoint {
    date: string;
    avg: number;
    count: number;
}

export const currency = (n: number): string =>
    n.toLocaleString('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

/** A job whose hour passed without being closed is one "to close", as the calendar and the Jobs page say. */
export const stateLabel = (state: string): string => (state === 'past_due' ? 'To close' : statusLabel(state));

/** Under the number when every job is in one state: "completed job", "jobs, all completed", "job to close". */
export function onlyState(state: string, count: number): string {
    const label = statusLabel(state).toLowerCase();
    if (state === 'past_due') return count === 1 ? 'job to close' : 'jobs to close';
    if (state === 'arrived') return count === 1 ? 'job you’ve arrived at' : 'jobs you’ve arrived at';
    if (count !== 1) return `jobs, all ${label}`;
    // A one-word state reads before the noun ("completed job"); a phrase after it ("job in progress").
    return label.includes(' ') ? `job ${label}` : `${label} job`;
}

export interface Summary {
    revenueTotal: number;
    finishedJobs: number;
    otherJobs: number;
    otherRevenue: number;
    unpricedJobs: number;
    conversionRate: number;
}

const sum = <T>(items: T[], value: (item: T) => number): number => items.reduce((acc, item) => acc + value(item), 0);

/** The period in figures: work done, jobs finished, what the top services leave out, and the completion rate. */
export function summaryOf(revenueSeries: RevenuePoint[], services: TopService[], funnel: Funnel): Summary {
    const revenueTotal = sum(revenueSeries, (p) => p.total);
    // The series has every day of the period; the days with a job finished are the work.
    const finishedJobs = sum(revenueSeries, (p) => p.jobs ?? 0);
    const allJobs = funnel.scheduled + funnel.in_progress + funnel.completed + funnel.cancelled;
    return {
        revenueTotal,
        finishedJobs,
        // The list shows the five with the most work done; the rest is one row, so it adds up to the work done above.
        otherJobs: Math.max(0, finishedJobs - sum(services, (s) => s.count)),
        otherRevenue: Math.max(0, Math.round((revenueTotal - sum(services, (s) => s.revenue)) * 100) / 100),
        unpricedJobs: sum(revenueSeries, (p) => p.unpriced ?? 0),
        conversionRate: allJobs > 0 ? Math.round((funnel.completed * 100) / allJobs) : 0,
    };
}
