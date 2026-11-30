import type { ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { currency } from '../utils';

export interface EarningsStats {
    /** Cents: the value of the jobs completed this month, at their booked prices. Money in is `collectedMtd`. */
    totalEarnings?: number;
    /** Whole dollars a month, as the pro set it. */
    monthlyGoal?: number | null;
    collectedMtd?: number;
    /** Owed on the invoices sent, after deposits; overdue included. */
    outstandingTotal?: number;
    overdueTotal?: number;
    /** Cents, over the jobs that have a price; null when none has one yet. */
    avgJobValue?: number | null;
    /** Jobs finished this month with no price yet: they count once the pro adds it. */
    unpricedJobs?: number;
}

/** The month so far, its goal when there is one, and the finished jobs it cannot count yet. */
function MonthTotal({
    totalDollars,
    goal,
    unpriced,
}: {
    totalDollars: number;
    goal: number;
    unpriced: number;
}): ReactElement {
    const hasGoal = goal > 0;
    return (
        <div className="min-w-0">
            <p className="num-tabular font-display text-4xl font-semibold tracking-tight text-foreground">
                ${Math.round(totalDollars).toLocaleString('en-US')}
            </p>
            {hasGoal ? (
                <a
                    href="/portal/contractor/earnings?goal=1"
                    className="mt-1 inline-flex min-h-8 items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                >
                    Goal{' '}
                    <span className="num-tabular font-medium text-foreground">${goal.toLocaleString('en-US')}</span>
                </a>
            ) : null}
            {unpriced > 0 ? (
                <a
                    href="/portal/contractor/projects?status=completed"
                    className="mt-1 flex min-h-8 items-center text-xs text-warning-ink underline-offset-4 hover:underline"
                >
                    {unpriced === 1
                        ? '1 finished job has no price yet'
                        : `${String(unpriced)} finished jobs have no price yet`}
                </a>
            ) : null}
        </div>
    );
}

/** Four across only when the tile has the room: in a third of the page, "$15,538.81" ran into the next figure. */
function SubStats({ stats }: { stats: EarningsStats }): ReactElement {
    return (
        <div className="@container mt-4">
            <div className="grid grid-cols-2 gap-3 @md:grid-cols-4">
                {/* The overdue part right beside what is outstanding, in two columns or four: under Collected it read as part of it. */}
                <SubStat label="Outstanding" value={currency(stats.outstandingTotal)} />
                <SubStat
                    label="Of that, overdue"
                    value={currency(stats.overdueTotal)}
                    tone={(stats.overdueTotal ?? 0) > 0 ? 'danger' : undefined}
                />
                <SubStat label="Collected" value={currency(stats.collectedMtd)} />
                {/* An average in whole dollars: "$396.02" read as a figure made up to the cent. */}
                <SubStat
                    label="Avg. job value"
                    value={stats.avgJobValue != null ? currency(Math.round(stats.avgJobValue / 100) * 100) : 'Not set'}
                />
            </div>
        </div>
    );
}

/**
 * EarningsBlock, month-to-date earnings with progress ring against a goal, 4 sub-stats (Collected / Pending / Overdue /
 * Avg job value), and a "Set goal" CTA when no goal is set yet.
 */
export function EarningsBlock({ stats }: { stats: EarningsStats }): ReactElement {
    const totalDollars = (stats.totalEarnings ?? 0) / 100;
    const goal = stats.monthlyGoal ?? 0;
    const pct = goal > 0 ? Math.min(100, Math.round((totalDollars / goal) * 100)) : 0;

    return (
        <BentoTile col={{ base: 12, xl: 4 }}>
            <p className="text-[13px] font-semibold tracking-tight text-foreground">Work done this month</p>
            <div className="mt-2 flex items-start justify-between gap-3">
                <MonthTotal totalDollars={totalDollars} goal={goal} unpriced={stats.unpricedJobs ?? 0} />
                {goal > 0 ? <ProgressRing pct={pct} /> : null}
            </div>
            <SubStats stats={stats} />
            {goal > 0 ? null : <SetGoalCallout />}
        </BentoTile>
    );
}

function ProgressRing({ pct }: { pct: number }): ReactElement {
    // Empty ring with the `0% of goal` label below it.
    const r = 30;
    const circumference = 2 * Math.PI * r;
    const dashOffset = circumference - (pct / 100) * circumference;
    return (
        <div className="flex shrink-0 flex-col items-center gap-0.5">
            <svg viewBox="0 0 72 72" className="h-16 w-16 -rotate-90">
                <circle
                    cx="36"
                    cy="36"
                    r={r}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="5"
                    className="text-muted/60"
                />
                <circle
                    cx="36"
                    cy="36"
                    r={r}
                    fill="none"
                    stroke="var(--portal-accent)"
                    strokeWidth="5"
                    strokeLinecap="round"
                    strokeDasharray={circumference}
                    strokeDashoffset={dashOffset}
                    className="transition-[stroke-dashoffset] duration-700 ease-out"
                />
            </svg>
            <p className="num-tabular text-center text-[11px] font-medium text-muted-foreground">
                <span className="text-foreground">{pct}%</span>
                <br />
                of goal
            </p>
        </div>
    );
}

function SubStat({ label, value, tone }: { label: string; value: string; tone?: 'danger' | undefined }): ReactElement {
    return (
        <div>
            <p className="text-[11px] font-medium text-muted-foreground">{label}</p>
            <p
                className={cn(
                    'num-tabular mt-0.5 font-display text-base font-semibold',
                    tone === 'danger' ? 'text-destructive' : 'text-foreground',
                )}
            >
                {value}
            </p>
        </div>
    );
}

function SetGoalCallout(): ReactElement {
    return (
        <div className="mt-3 flex items-center justify-between gap-2 rounded-lg border border-dashed border-border/60 bg-muted/20 p-2.5 text-xs">
            <span className="text-muted-foreground">Set a monthly goal to see how each month compares.</span>
            <Button asChild size="sm" variant="outline" className="h-9 shrink-0 text-xs">
                <a href="/portal/contractor/earnings?goal=1">Set goal</a>
            </Button>
        </div>
    );
}
