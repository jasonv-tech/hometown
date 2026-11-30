import type { ReactElement } from 'react';
import { StatusBadge } from '@/components/ui/StatusBadge';
import type { Columns } from '@/components/ui/data-table/columns';
import { formatAppointmentTime, formatJobAmount, formatPhone } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';

export interface Job {
    id: number;
    title: string | null;
    scheduled_at: string | null;
    status: string;
    past_due: boolean;
    did_not_happen?: boolean;
    coming_up: boolean;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
    address: string | null;
    details: string | null;
    customer: {
        name: string;
        email: string | null;
        phone: string | null;
        reachable?: boolean;
        has_account?: boolean;
        texts_off?: boolean;
    } | null;
}

export type Filter = 'all' | 'past_due' | 'ahead' | 'under_way' | 'completed' | 'cancelled';

export const FILTERS: { value: Filter; label: string }[] = [
    { value: 'all', label: 'All jobs' },
    { value: 'past_due', label: 'To close' },
    { value: 'ahead', label: 'Coming up' },
    { value: 'under_way', label: 'Under way' },
    { value: 'completed', label: 'Completed' },
    { value: 'cancelled', label: 'Cancelled' },
];

const UNDER_WAY = ['on_route', 'arrived', 'in_progress'];

export const NO_JOBS: Job[] = [];

export function matches(job: Job, filter: Filter): boolean {
    switch (filter) {
        case 'past_due':
            return job.past_due;
        case 'ahead':
            return job.coming_up;
        case 'under_way':
            return UNDER_WAY.includes(job.status);
        case 'completed':
        case 'cancelled':
            return job.status === filter;
        case 'all':
            return true;
    }
}

export function filterFromUrl(): Filter {
    const wanted = new URLSearchParams(window.location.search).get('status');
    return FILTERS.some((f) => f.value === wanted) ? (wanted as Filter) : 'all';
}

export function JobStatus({ job }: { job: Job }): ReactElement {
    if (job.past_due) return <StatusBadge status="past_due" label="To close" size="sm" />;
    // A visit that didn't happen reads as it does for the customer, not as a cancellation.
    return <StatusBadge status={job.status} label={job.did_not_happen ? 'Didn’t happen' : undefined} size="sm" />;
}

export const when = (job: Job): string =>
    job.scheduled_at ? formatAppointmentTime(job.scheduled_at) : 'Not scheduled yet';

/** What was charged, the estimate, or "No price yet" for a finished job with none. */
export function JobAmount({ job, className }: { job: Job; className?: string }): ReactElement {
    const amount = formatJobAmount(job);
    if (amount === null) return <span className="sr-only">No price</span>;
    return (
        <span
            className={cn(
                'tabular-nums',
                amount === 'No price yet' ? 'text-muted-foreground' : 'font-medium text-foreground',
                className,
            )}
        >
            {amount}
        </span>
    );
}

export function columnsFor(onSelect: (job: Job) => void): Columns<Job> {
    return [
        {
            id: 'customer',
            accessorFn: (job) => `${job.customer?.name ?? ''} ${job.customer?.phone ?? ''}`,
            header: 'Customer',
            cell: ({ row }) => {
                const customer = row.original.customer;
                return (
                    // Two lines tall with or without a phone, so every row has the same height.
                    <div className="flex min-h-10 min-w-0 flex-col items-start justify-center">
                        <button
                            type="button"
                            onClick={() => {
                                onSelect(row.original);
                            }}
                            className="max-w-full truncate rounded-sm text-left text-sm font-medium text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            {customer?.name || 'No customer on file'}
                        </button>
                        {/* Without a name the name is the number: once is enough. */}
                        {customer?.phone && formatPhone(customer.phone) !== customer.name ? (
                            <p className="max-w-full truncate text-xs text-muted-foreground tabular-nums">
                                {formatPhone(customer.phone)}
                            </p>
                        ) : null}
                        {customer?.texts_off ? <TextsOffBadge /> : null}
                    </div>
                );
            },
        },
        {
            id: 'title',
            accessorFn: (job) => job.title ?? '',
            header: 'Job',
            cell: ({ row }) => <span className="text-sm text-foreground">{row.original.title ?? 'Job'}</span>,
        },
        {
            id: 'scheduled_at',
            header: 'When',
            cell: ({ row }) => (
                <span className="text-sm whitespace-nowrap text-muted-foreground tabular-nums">
                    {when(row.original)}
                </span>
            ),
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row }) => <JobStatus job={row.original} />,
        },
        {
            id: 'price',
            header: () => <span className="block text-right">Price</span>,
            cell: ({ row }) => <JobAmount job={row.original} className="block text-right text-sm" />,
        },
    ];
}
