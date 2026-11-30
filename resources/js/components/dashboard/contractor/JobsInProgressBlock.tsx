import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconAlertTriangle, IconBriefcase2, IconChevronRight, IconUser } from '@/components/icons';
import { listStagger, listItem } from '@/lib/motion';
import { formatAppointmentTime } from '@/lib/formatters';
import { isOnlyANumber } from '@/lib/phone';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';
import { initials, isUnderWay } from '../utils';
import type { AppointmentLite } from '../types';

interface Props {
    /** Jobs ahead and under way, soonest first. */
    items: AppointmentLite[];
    /** Jobs whose hour passed without being closed. */
    pastDue: AppointmentLite[];
    pastDueCount: number;
}

/** What is coming up, and the past jobs still waiting to be marked done. */
export function JobsInProgressBlock({ items, pastDue, pastDueCount }: Props): ReactElement {
    // A job already under way, or a request from earlier today, is not "coming up" on its own.
    const today = items.some((job) => isUnderWay(job.status) || job.earlier_today);
    return (
        <BentoTile col={{ base: 12, xl: 5 }}>
            <div className="flex items-start justify-between gap-2">
                <p className="text-[13px] font-semibold tracking-tight text-foreground">
                    {today ? 'Today and coming up' : 'Coming up'}
                </p>
                <Button asChild size="sm" variant="ghost" className="-my-2 h-9 gap-1 text-xs">
                    <a href="/portal/contractor/projects">
                        All jobs <IconChevronRight size={12} stroke={2} />
                    </a>
                </Button>
            </div>

            {pastDueCount > 0 && (
                <a
                    href="/portal/contractor/projects?status=past_due"
                    className="mt-3 flex items-center gap-3 rounded-lg border border-border bg-muted px-3 py-2.5 text-sm transition-colors hover:bg-muted"
                >
                    <IconAlertTriangle size={16} stroke={1.75} className="shrink-0 text-warning-ink" aria-hidden />
                    <span className="min-w-0 flex-1 text-foreground">
                        <span className="font-medium">
                            {pastDueCount} past {pastDueCount === 1 ? 'job' : 'jobs'} to close.
                        </span>{' '}
                        <span className="text-muted-foreground">
                            {pastDue[0]?.title
                                ? `Starting with ${pastDue[0].title}.`
                                : pastDueCount === 1
                                  ? 'Mark it done, or say it didn’t happen.'
                                  : 'Mark them done, or say they didn’t happen.'}
                        </span>
                    </span>
                    <IconChevronRight size={14} stroke={2} className="shrink-0 text-muted-foreground" aria-hidden />
                </a>
            )}

            {items.length === 0 ? <EmptyState /> : <JobList items={items} />}
        </BentoTile>
    );
}

function EmptyState() {
    return (
        <div className="mt-3 flex flex-1 flex-col items-center justify-center gap-2 py-8 text-center">
            <IconBriefcase2 size={22} stroke={1.5} className="text-muted-foreground/60" />
            <div>
                <p className="text-sm font-semibold text-foreground">Nothing on the schedule</p>
                <p className="mt-0.5 max-w-xs text-[13px] leading-5 text-muted-foreground">
                    Jobs you schedule, and the ones Homie books for you, show up here.
                </p>
            </div>
        </div>
    );
}

function JobList({ items }: { items: AppointmentLite[] }) {
    return (
        <motion.ul variants={listStagger} initial="hidden" animate="visible" className="mt-3 space-y-1">
            {items.slice(0, 4).map((appt) => (
                <JobRow key={appt.id} appt={appt} />
            ))}
        </motion.ul>
    );
}

function JobRow({ appt }: { appt: AppointmentLite }) {
    const name = appt.customer || 'Customer';
    const underWay = isUnderWay(appt.status);
    const hour = (at: string) => formatAppointmentTime(at, { hour: 'numeric', minute: '2-digit' });
    return (
        <motion.li variants={listItem}>
            <a
                href={`/portal/contractor/projects/${String(appt.id)}`}
                className="flex items-center gap-3 rounded-lg border border-transparent px-2 py-2 transition-colors hover:border-border hover:bg-muted/40"
            >
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-portal-accent-soft text-[11px] font-semibold text-foreground">
                    {/* A customer known only by a number has no initials: "(5" read as broken. */}
                    {isOnlyANumber(name) ? <IconUser size={16} aria-hidden /> : initials(name)}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium text-foreground">{appt.title ?? 'Job'}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {name}
                        {appt.scheduled_at &&
                            // Today's, said as today's: a date beside a job already started read as one still to come.
                            ` · ${appt.earlier_today ? `Earlier today, ${hour(appt.scheduled_at)}` : underWay ? `Under way, ${hour(appt.scheduled_at)}` : formatAppointmentTime(appt.scheduled_at)}`}
                    </p>
                    {/* Under the job, as on Jobs: beside it, on a phone, it cut the job and its day. */}
                    {appt.texts_off && (
                        <div className="mt-1">
                            <TextsOffBadge />
                        </div>
                    )}
                </div>
                {underWay && <span className="pulse-dot shrink-0" aria-hidden />}
            </a>
        </motion.li>
    );
}
