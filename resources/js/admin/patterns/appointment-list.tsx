import type { ReactElement } from 'react';
import * as React from 'react';
import { Link } from '@inertiajs/react';
import { appointmentStatus, hasNoPriceYet, isCalledOff, showsAmount } from '@/admin/lib/appointment-status';
import { formatDateTZ, formatJobPrice, type PricedJob } from '@/admin/lib/formatters';
import { Badge } from '@/admin/ui/badge';
import { cn } from '@/admin/lib/cn';

/**
 * The appointments on a record's page: a user, a customer, a pro. These lists sit in columns of different widths at the
 * same screen size, so a row follows the list's own width: one line once every column fits (42rem), and below that the
 * number, the job and the status on the first line, the day and the price under the job.
 */
export function AppointmentList({ children }: { children: React.ReactNode }): ReactElement {
    return <ul className="@container divide-y divide-[hsl(var(--v2-border))] text-sm">{children}</ul>;
}

export interface AppointmentRowProps {
    id: number;
    service: string;
    /** A second line under the job: who it is for, or who does it. */
    detail?: string | null;
    when: string;
    /** Top right: the status, or the price when the list has no status. */
    end: React.ReactNode;
    /** Under the end: the price, when the end is the status. */
    amount?: React.ReactNode;
}

/** In place of a price a finished job doesn't have yet, quieter than a figure. */
function NoPriceYet() {
    return <span className="font-normal whitespace-nowrap text-[hsl(var(--v2-fg-muted))]">No price yet</span>;
}

/**
 * A job's money in the panel's lists, one way everywhere: "No price yet" for a finished job
 * without one, and a cancelled or declined job's estimate quieter than money that came in.
 */
export function JobAmount({
    job,
    empty = '—',
}: {
    job: PricedJob & { status?: string | number | null };
    empty?: string;
}): ReactElement {
    if (hasNoPriceYet(job)) return <NoPriceYet />;

    return (
        <span
            className={cn(
                'whitespace-nowrap tabular-nums',
                isCalledOff(job.status) && 'font-normal text-[hsl(var(--v2-fg-muted))]',
            )}
        >
            {formatJobPrice(job, empty)}
        </span>
    );
}

export function AppointmentRow({ id, service, detail, when, end, amount }: AppointmentRowProps): ReactElement {
    const href = `/dashboard/v2/appointments/${String(id)}`;
    return (
        <li className="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-0.5 py-2.5 @2xl:flex @2xl:gap-4">
            {/* One stop for the keyboard and one name for a screen reader: the service's link below. */}
            <Link
                href={href}
                tabIndex={-1}
                aria-hidden="true"
                className="font-mono text-xs text-[hsl(var(--v2-fg))] hover:underline @2xl:w-12 @2xl:shrink-0"
            >
                #{id}
            </Link>
            <span className="min-w-0 @2xl:flex-1">
                <Link
                    href={href}
                    className="block truncate font-medium text-[hsl(var(--v2-fg))] hover:underline"
                    title={service}
                >
                    {service}
                </Link>
                {detail ? (
                    <span className="block truncate text-xs text-[hsl(var(--v2-fg-muted))]" title={detail}>
                        {detail}
                    </span>
                ) : null}
            </span>
            <span className="flex justify-end @2xl:order-last @2xl:w-28 @2xl:shrink-0">{end}</span>
            <span className="col-start-2 whitespace-nowrap text-[hsl(var(--v2-fg-muted))] @2xl:w-48 @2xl:shrink-0">
                {when}
            </span>
            {/* Held when a row has none, so the days of every row line up; a list without prices has no column. */}
            {amount !== undefined ? (
                <span className="text-right font-medium whitespace-nowrap text-[hsl(var(--v2-fg))] tabular-nums @2xl:w-28 @2xl:shrink-0">
                    {amount}
                </span>
            ) : null}
        </li>
    );
}

type ListedJob = PricedJob & {
    id: number;
    service: string;
    scheduled_at: string | null;
    status: string | number;
    price_min?: number | string | null;
};

/** A record's jobs, each with its status top right and its price under it; `detail` names who it is for or who does it. */
export function StatusRows<T extends ListedJob>({
    jobs,
    detail,
}: {
    jobs: T[];
    detail: (job: T) => string | null;
}): ReactElement {
    return (
        <AppointmentList>
            {jobs.map((a) => {
                const s = appointmentStatus(a.status, a.scheduled_at);
                return (
                    <AppointmentRow
                        key={a.id}
                        id={a.id}
                        service={a.service}
                        detail={detail(a)}
                        when={a.scheduled_at ? formatDateTZ(a.scheduled_at) : 'Not scheduled yet'}
                        end={<Badge tone={s.tone}>{s.label}</Badge>}
                        amount={showsAmount(a) ? <JobAmount job={a} /> : null}
                    />
                );
            })}
        </AppointmentList>
    );
}
