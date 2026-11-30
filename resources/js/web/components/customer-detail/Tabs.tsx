import type { ReactElement, ReactNode } from 'react';
import { motion } from 'framer-motion';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { IconBriefcase2, IconCalendarEvent, IconCurrencyDollar, IconFileText } from '@/components/icons';
import { fadeIn } from '@/lib/motion';
import { formatAppointmentTime, formatDate, formatDollars, formatRelativeTime } from '@/lib/formatters';
import type { CrmCustomer, CrmDeal, CrmQuote } from '@/types/crm';
import type { Job, TimelineEntry } from './types';

/** A confirmed job whose hour has passed without being closed. */
// The server decides it, by the same rule as the Jobs list and the calendar.
function jobStatus(job: Job): { status: string; label?: string } {
    return job.past_due ? { status: 'past_due', label: 'To close' } : { status: job.status };
}

/** The work done for them, or that none of it has a price yet, and how many jobs it leaves out. */
function workDoneOf(customer: CrmCustomer): { value: string; sub: string | undefined } {
    const cents = customer.work_done_cents ?? 0;
    const unpriced = customer.unpriced ?? 0;
    if (cents === 0 && unpriced > 0) return { value: 'No price yet', sub: undefined };
    return {
        value: formatDollars(cents / 100),
        sub:
            cents > 0 && unpriced > 0
                ? `${String(unpriced)} ${unpriced === 1 ? 'job' : 'jobs'} with no price yet`
                : undefined,
    };
}

function Timeline({ entries }: { entries: TimelineEntry[] }): ReactElement {
    return (
        <Card className="shadow-sm">
            <CardHeader className="pb-2">
                <CardTitle className="text-base">Activity</CardTitle>
            </CardHeader>
            <CardContent>
                {entries.length === 0 ? (
                    <p className="py-6 text-center text-sm text-muted-foreground">
                        Quotes, payments and notes for this customer show up here.
                    </p>
                ) : (
                    <ol className="divide-y divide-border">
                        {entries.map((entry) => (
                            <li
                                key={entry.id}
                                className="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0"
                            >
                                <p className="min-w-0 text-sm text-foreground">{entry.summary}</p>
                                <time
                                    dateTime={entry.occurred_at ?? undefined}
                                    className="shrink-0 text-xs text-muted-foreground tabular-nums"
                                >
                                    {entry.occurred_at ? formatRelativeTime(entry.occurred_at) : ''}
                                </time>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}

export function OverviewTab({
    customer,
    timeline,
    quotes,
    jobs,
}: {
    customer: CrmCustomer;
    timeline: TimelineEntry[];
    quotes: CrmQuote[];
    jobs: Job[];
}): ReactElement {
    const upcoming = jobs.filter(
        (job) => ['pending', 'scheduled', 'rescheduled'].includes(job.status) && !job.past_due,
    ).length;
    const openQuotes = quotes.filter((q) => ['sent', 'viewed'].includes(q.status)).length;

    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible" className="space-y-4">
            <div className="grid grid-cols-2 gap-3 2xl:grid-cols-4">
                <KpiStatCard
                    label="Jobs"
                    value={customer.appointments_count ?? jobs.length}
                    icon={IconBriefcase2}
                    accentColor="indigo"
                />
                <KpiStatCard label="Upcoming" value={upcoming} icon={IconCalendarEvent} accentColor="emerald" />
                <KpiStatCard label="Open quotes" value={openQuotes} icon={IconFileText} accentColor="sky" />
                <KpiStatCard
                    label="Work done"
                    {...workDoneOf(customer)}
                    icon={IconCurrencyDollar}
                    accentColor="amber"
                />
            </div>
            <Timeline entries={timeline} />
        </motion.div>
    );
}

function RowLink({ href, children }: { href: string; children: ReactNode }): ReactElement {
    return (
        <li>
            <a
                href={href}
                className="flex items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-muted/60 sm:px-5"
            >
                {children}
            </a>
        </li>
    );
}

export function JobsTab({ jobs }: { jobs: Job[] }): ReactElement {
    if (jobs.length === 0) {
        return (
            <EmptyState
                icon={<IconBriefcase2 size={24} />}
                title="No jobs yet"
                description="Jobs you book for this customer show up here."
            />
        );
    }

    return (
        <Card className="overflow-hidden p-0 shadow-sm">
            <ul className="divide-y divide-border">
                {jobs.map((job) => {
                    const badge = jobStatus(job);
                    return (
                        <RowLink key={job.id} href={`/portal/contractor/projects/${String(job.id)}`}>
                            <div className="min-w-0">
                                <p className="truncate font-medium text-foreground">{job.service_title || 'Job'}</p>
                                <p className="mt-0.5 text-sm text-muted-foreground tabular-nums">
                                    {job.scheduled_at ? formatAppointmentTime(job.scheduled_at) : 'Not scheduled yet'}
                                    {job.price != null ? ` · ${formatDollars(job.price)}` : null}
                                </p>
                            </div>
                            <StatusBadge status={badge.status} label={badge.label} size="sm" />
                        </RowLink>
                    );
                })}
            </ul>
        </Card>
    );
}

export function QuotesTab({ quotes }: { quotes: CrmQuote[] }): ReactElement {
    if (quotes.length === 0) {
        return (
            <EmptyState
                icon={<IconFileText size={24} />}
                title="No quotes yet"
                description="Quotes you write for this customer show up here."
            />
        );
    }

    return (
        <Card className="overflow-hidden p-0 shadow-sm">
            <ul className="divide-y divide-border">
                {quotes.map((quote) => (
                    <RowLink key={quote.id} href={`/portal/contractor/quotes/${String(quote.id)}`}>
                        <div className="min-w-0">
                            <p className="truncate font-medium text-foreground">Quote {quote.number}</p>
                            <p className="mt-0.5 text-sm text-muted-foreground tabular-nums">
                                {formatDollars(quote.total_cents / 100)} · {formatDate(quote.created_at)}
                            </p>
                        </div>
                        <StatusBadge status={quote.status} label={quote.status_label} size="sm" />
                    </RowLink>
                ))}
            </ul>
        </Card>
    );
}

export function DealsTab({ deals }: { deals: CrmDeal[] }): ReactElement {
    return (
        <Card className="overflow-hidden p-0 shadow-sm">
            <ul className="divide-y divide-border">
                {deals.map((deal) => (
                    <li key={deal.id} className="flex items-center justify-between gap-4 px-4 py-3 sm:px-5">
                        <div className="min-w-0">
                            <p className="truncate font-medium text-foreground">{deal.title}</p>
                            <p className="mt-0.5 text-sm text-muted-foreground tabular-nums">
                                {deal.value_cents != null ? formatDollars(deal.value_cents / 100) : 'No value set'}
                                {deal.expected_close_at ? ` · closes ${formatDate(deal.expected_close_at)}` : null}
                            </p>
                        </div>
                        <StatusBadge status={deal.stage} label={deal.stage_label} size="sm" />
                    </li>
                ))}
            </ul>
        </Card>
    );
}
