import type { ReactElement } from 'react';
import { CalendarDays, CheckCircle2, DollarSign } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import EmptyState from '@/components/ui/EmptyState';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';

/** closed: the jobs marked done today, whatever day they were for. unpriced: of those, the ones with no price yet. */
interface Summary {
    date: string;
    closed: number;
    earned: number;
    unpriced: number;
    tomorrow: number;
}
interface ClosedJob {
    id: number;
    title: string;
    client: string | null;
    price: number | null;
}
interface TomorrowJob {
    id: number;
    time: string | null;
    title: string;
    client: string | null;
}

const money = (value: number): string =>
    `$${value.toLocaleString('en-US', { minimumFractionDigits: Number.isInteger(value) ? 0 : 2, maximumFractionDigits: 2 })}`;

const NO_SUMMARY: Summary = { date: '', closed: 0, earned: 0, unpriced: 0, tomorrow: 0 };

function DayFigures({ summary }: { summary: Summary }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 max-sm:[&>*:last-child:nth-child(odd)]:col-span-2">
            <KpiStatCard
                label="Jobs done today"
                value={String(summary.closed)}
                icon={CheckCircle2}
                accentColor="emerald"
            />
            <KpiStatCard
                label="Work done today"
                // With no price on any of them, the figure is not $0: it is still to come.
                value={summary.earned === 0 && summary.unpriced > 0 ? 'No price yet' : money(summary.earned)}
                // A job done with no price yet is not $0 of work: the page says it is missing.
                sub={
                    summary.unpriced > 0
                        ? `${String(summary.unpriced)} ${summary.unpriced === 1 ? 'job has' : 'jobs have'} no price yet`
                        : undefined
                }
                icon={DollarSign}
                accentColor="sky"
            />
            <KpiStatCard
                label="Booked for tomorrow"
                value={String(summary.tomorrow)}
                icon={CalendarDays}
                accentColor="indigo"
            />
        </div>
    );
}

function DoneToday({ closedJobs }: { closedJobs: ClosedJob[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Done today</CardTitle>
            </CardHeader>
            <CardContent>
                {closedJobs.length === 0 ? (
                    <EmptyState
                        title="No jobs done today"
                        description="A job counts here once you mark it done."
                        action={
                            <Button variant="outline" size="sm" asChild>
                                <a href="/portal/contractor/projects">Open your jobs</a>
                            </Button>
                        }
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {closedJobs.map((job) => (
                            <li key={job.id} className="flex items-start justify-between gap-4 py-3 text-sm">
                                <div className="min-w-0">
                                    <p className="truncate font-medium text-foreground">{job.title}</p>
                                    {job.client ? <p className="truncate text-muted-foreground">{job.client}</p> : null}
                                </div>
                                {job.price !== null ? (
                                    <p className="shrink-0 font-medium text-foreground tabular-nums">
                                        {money(job.price)}
                                    </p>
                                ) : (
                                    <a
                                        href={`/portal/contractor/projects/${String(job.id)}`}
                                        className="shrink-0 text-muted-foreground hover:text-foreground hover:underline"
                                    >
                                        No price yet
                                    </a>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function Tomorrow({ tomorrowJobs }: { tomorrowJobs: TomorrowJob[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Tomorrow</CardTitle>
            </CardHeader>
            <CardContent>
                {tomorrowJobs.length === 0 ? (
                    <EmptyState
                        title="Nothing booked for tomorrow"
                        description="New bookings show up here and on your calendar."
                        action={
                            <Button variant="outline" size="sm" asChild>
                                <a href="/portal/contractor/calendar">Open the calendar</a>
                            </Button>
                        }
                    />
                ) : (
                    <ul className="divide-y divide-border">
                        {tomorrowJobs.map((job) => (
                            <li key={job.id} className="flex items-start gap-4 py-3 text-sm">
                                <span className="w-16 shrink-0 font-medium text-foreground tabular-nums">
                                    {job.time}
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate font-medium text-foreground">{job.title}</p>
                                    {job.client ? <p className="truncate text-muted-foreground">{job.client}</p> : null}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

/** The day's close: what got done, what it earned and what is booked for tomorrow. */
export default function ContractorEndOfDay({ user, profileContext }: PortalPageProps): ReactElement {
    const summary = usePageProps<Summary>('summary', NO_SUMMARY);
    const closedJobs = usePageProps<ClosedJob[]>('closed-jobs', []);
    const tomorrowJobs = usePageProps<TomorrowJob[]>('tomorrow-jobs', []);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="daily-briefing"
            title="End of day"
            subtitle={summary.date}
            breadcrumbs={[{ label: 'Daily brief', href: '/portal/contractor/daily-briefing' }, { label: 'End of day' }]}
        >
            <DayFigures summary={summary} />
            <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <DoneToday closedJobs={closedJobs} />
                <Tomorrow tomorrowJobs={tomorrowJobs} />
            </div>
        </PageShell>
    );
}
