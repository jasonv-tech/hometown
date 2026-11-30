import type { ReactElement } from 'react';
import { TrendingDown, TrendingUp } from 'lucide-react';
import {
    IconCalendarEvent,
    IconCash,
    IconChartLine,
    IconCoin,
    IconHeadset,
    IconUserCheck,
    IconUsers,
    IconUsersGroup,
} from '@tabler/icons-react';
import { pctChange } from '@/admin/lib/trend';
import { StatCard, StatStrip } from '@/admin/patterns/stat-card';
import { cents, money, type Stats } from './dashboardData';

/** A change against the period before, and which period that is, on its own line under the figure. */
function TrendBadge({
    current,
    prev,
    against,
}: {
    current: number;
    prev: number;
    against: string;
}): ReactElement | null {
    const pct = pctChange(current, prev);
    if (pct == null) return null;
    const up = pct >= 0;
    const Icon = up ? TrendingUp : TrendingDown;
    return (
        <p
            className={`flex items-center gap-1 text-[11px] font-medium sm:text-xs ${up ? 'text-[hsl(var(--v2-success-fg))]' : 'text-[hsl(var(--v2-destructive-fg))]'}`}
        >
            <Icon className="size-3 shrink-0" aria-hidden />
            <span>
                {up ? '+' : ''}
                {pct}% vs {against}
            </span>
        </p>
    );
}

/** How many jobs finished this month, and whether every one has its price. */
function workDoneHint(stats: Stats): string {
    const done = stats.completed_this_month;
    const unpriced = stats.completed_unpriced_this_month;
    if (done === 0) return 'No jobs finished yet';
    if (unpriced > 0) return `${String(done)} ${done === 1 ? 'job' : 'jobs'}, ${String(unpriced)} with no price yet`;
    return done === 1 ? '1 job, with a price' : `${String(done)} jobs, all with a price`;
}

const ROW = 'grid-cols-2 lg:grid-cols-3';
const WIDE = 'col-span-2 flex lg:col-span-1 [&>*]:flex-1';

/** Today: the jobs, and what waits on the team. */
export function TodayRow({ stats }: { stats: Stats }): ReactElement {
    const toClose = stats.jobs_past_due > 0 ? ` · ${String(stats.jobs_past_due)} to close` : '';
    return (
        <StatStrip className={ROW}>
            <StatCard
                strip
                label="Jobs today"
                value={stats.appointments_today}
                icon={IconCalendarEvent}
                tone="primary"
                hint={`${String(stats.appointments_this_week)} this week, ${String(stats.appointments_last_week)} last week${toClose}`}
            />
            <StatCard
                strip
                label="Pros waiting for approval"
                value={stats.pending_contractors}
                icon={IconUserCheck}
                tone="warning"
                hint={`${String(stats.pending_contractors_ready)} ready to approve · ${String(stats.new_contractors_this_week)} signed up this week`}
            />
            <div className={WIDE}>
                <StatCard
                strip
                    label="Unresolved tickets"
                    value={stats.open_tickets}
                    icon={IconHeadset}
                    tone="info"
                    hint={`${String(stats.support_resolved_this_week)} resolved this week`}
                />
            </div>
        </StatStrip>
    );
}

/** This month: the jobs and the money. */
export function MonthRow({ stats }: { stats: Stats }): ReactElement {
    const { jobs_this_month: jobs } = stats;
    return (
        <StatStrip className={ROW}>
            <StatCard
                strip
                label="Booked this month"
                value={jobs.booked}
                icon={IconCalendarEvent}
                tone="primary"
                hint={`${String(jobs.done)} done, ${String(jobs.cancelled)} cancelled or declined`}
            />
            <StatCard
                strip
                label="Work done this month"
                value={money(stats.revenue_mtd)}
                icon={IconChartLine}
                tone="success"
                trend={
                    <TrendBadge
                        current={stats.revenue_mtd}
                        prev={stats.revenue_last_month_so_far}
                        against="the same days last month"
                    />
                }
                hint={workDoneHint(stats)}
            />
            <div className={WIDE}>
                <StatCard
                strip
                    label="Paid to pros this month"
                    value={money(stats.paid_to_pros_month_cents)}
                    icon={IconCash}
                    tone="success"
                    hint="Card payments, and the cash, checks and transfers the pros recorded"
                />
            </div>
        </StatStrip>
    );
}

/** Growth, and what the model costs. */
export function GrowthRow({ stats }: { stats: Stats }): ReactElement {
    return (
        <StatStrip className={ROW}>
            <StatCard
                strip
                label="New customers this week"
                value={stats.new_customers_this_week}
                icon={IconUsers}
                tone="primary"
                hint={`${String(stats.added_to_pro_lists_this_week)} more added to pros’ lists without an account`}
            />
            <StatCard
                strip
                label="Paying pros"
                value={stats.paying_workforce + stats.paying_pro}
                icon={IconUsersGroup}
                tone="success"
                hint={`${String(stats.paying_workforce)} Workforce, ${String(stats.paying_pro)} Pro, through the app stores`}
            />
            <div className={WIDE}>
                <StatCard
                strip
                    label="AI cost today"
                    value={cents(stats.ai_cost_today_cents)}
                    icon={IconCoin}
                    tone="neutral"
                    hint={`${cents(stats.ai_cost_month_cents)} this month. Answers from the backup model count as $0.`}
                />
            </div>
        </StatStrip>
    );
}
