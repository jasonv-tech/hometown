import type { ReactElement } from 'react';
import type { ColumnDef } from '@tanstack/react-table';
import { StatusBadge, lifecycleBadgeKey } from '@/components/ui/StatusBadge';
import { customerName, formatPhone } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { CrmCustomer } from '@/types/crm';

export interface Filters {
    lifecycle_stage?: string;
    search?: string;
}

/** Someone with an account the pro has worked for and has no record of: read from their jobs (Customer::withAnAccount). */
export interface CustomerWithAnAccount {
    user_id: number;
    name: string;
    email: string | null;
    phone: string | null;
    jobs: number;
    /** The next job ahead, or the latest: the one the row opens. */
    job_id: number;
    next_job_at: string | null;
    last_job_at: string | null;
    work_done_cents: number;
    /** Finished jobs with no price yet. */
    unpriced?: number;
    ahead: boolean;
}

export interface CustomerFormData {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
}

export const EMPTY_CUSTOMER_FORM: CustomerFormData = {
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
};

export const LIFECYCLE_PILLS = [
    { label: 'All', value: '' },
    { label: 'Not booked yet', value: 'lead' },
    { label: 'Job booked', value: 'active' },
    { label: 'Past customers', value: 'customer' },
    { label: 'Gone quiet', value: 'dormant' },
    { label: 'Lost', value: 'churned' },
] as const;

/**
 * A customer's work done, and the finished jobs it leaves out: a job closed
 * without what was charged read as "$0" in the book, and a figure with one
 * missing read as all the work done for them.
 */
export function WorkDone({
    cents,
    unpriced = 0,
    className,
    note = true,
}: {
    cents: number;
    unpriced?: number | undefined;
    className: string;
    note?: boolean | undefined;
}): ReactElement {
    if (cents === 0 && unpriced > 0) return <p className="text-sm text-muted-foreground">No price yet</p>;
    return (
        <>
            <p className={`text-sm text-foreground tabular-nums ${className}`}>{formatCents(cents)}</p>
            {note && unpriced > 0 ? (
                <p className="text-xs whitespace-nowrap text-muted-foreground">{unpricedJobs(unpriced)}</p>
            ) : null}
        </>
    );
}

/** "1 job with no price yet": "1 with no price yet" left the reader asking 1 what. */
const unpricedJobs = (n: number): string => `${String(n)} ${n === 1 ? 'job' : 'jobs'} with no price yet`;

const currencyFmt = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

export const formatCents = (cents: number | null | undefined): string => {
    if (cents == null) return '$0';
    return currencyFmt.format(cents / 100);
};

const relativeDate = (iso: string | null | undefined): string => {
    if (!iso) return '—';
    try {
        const date = new Date(iso);
        const now = new Date();
        const diffMs = now.getTime() - date.getTime();
        const diffMin = Math.floor(diffMs / 60_000);
        if (diffMin < 1) return 'Just now';
        if (diffMin < 60) return `${String(diffMin)}m ago`;
        const diffHr = Math.floor(diffMin / 60);
        if (diffHr < 24) return `${String(diffHr)}h ago`;
        const diffDays = Math.floor(diffHr / 24);
        if (diffDays < 30) return `${String(diffDays)}d ago`;
        const diffMonths = Math.floor(diffDays / 30);
        if (diffMonths < 12) return `${String(diffMonths)}mo ago`;
        return `${String(Math.floor(diffMonths / 12))}y ago`;
    } catch {
        return iso;
    }
};

const healthColor = (score: number | null | undefined): string => {
    if (score == null) return 'bg-muted text-muted-foreground';
    if (score >= 70) return 'bg-success/10 text-success-ink';
    if (score >= 40) return 'bg-muted text-warning-ink';
    return 'bg-destructive/10 text-danger-ink';
};

export const hasName = (c: CrmCustomer): boolean => Boolean(c.full_name || c.first_name || c.last_name);

/** The line under a customer's name: their email, or their phone when the name is not already the phone. */
export const contactLine = (c: CrmCustomer): string => c.email || (hasName(c) ? formatPhone(c.phone_e164) : '');

function CustomerCell({ c }: { c: CrmCustomer }): ReactElement {
    // Known only by the number they texted from: named by it, as Jobs names them, never "No name yet".
    return (
        <a
            href={`/portal/contractor/customers/${String(c.id)}`}
            className="group flex min-h-10 min-w-0 flex-col justify-center"
        >
            <p
                className={cn(
                    'truncate text-sm font-medium text-foreground transition-colors group-hover:text-foreground',
                    !hasName(c) && 'tabular-nums',
                )}
            >
                {customerName(c) ?? 'Unnamed customer'}
            </p>
            {c.email && <p className="truncate text-xs text-muted-foreground">{c.email}</p>}
        </a>
    );
}

function HealthCell({ score }: { score: number | null | undefined }): ReactElement {
    // No score yet: nothing to show, not an empty pill.
    if (score == null) return <span className="text-sm text-muted-foreground">—</span>;
    return (
        <span
            className={cn(
                'inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums',
                healthColor(score),
            )}
        >
            {score}
        </span>
    );
}

export const columns: ColumnDef<CrmCustomer>[] = [
    {
        accessorKey: 'full_name',
        header: 'Customer',
        cell: ({ row }) => <CustomerCell c={row.original} />,
    },
    {
        accessorKey: 'phone_e164',
        header: 'Phone',
        meta: { className: 'hidden md:table-cell' },
        // Someone named by their number already shows it as the name: the column does not say it again.
        cell: ({ row }) => (
            <span className="text-sm text-muted-foreground tabular-nums">
                {(hasName(row.original) && formatPhone(row.original.phone_e164)) || '—'}
            </span>
        ),
    },
    {
        accessorKey: 'lifecycle_stage',
        header: 'Status',
        cell: ({ row }) => (
            <StatusBadge
                status={lifecycleBadgeKey(row.original.lifecycle_stage)}
                label={row.original.lifecycle_stage_label}
                size="sm"
            />
        ),
    },
    {
        accessorKey: 'health_score',
        header: 'Health',
        cell: ({ row }) => <HealthCell score={row.original.health_score} />,
    },
    {
        accessorKey: 'last_contact_at',
        header: 'Last contact',
        cell: ({ row }) => (
            <span className="text-sm text-muted-foreground">{relativeDate(row.original.last_contact_at)}</span>
        ),
    },
    {
        accessorKey: 'work_done_cents',
        header: 'Work done',
        meta: { className: 'hidden text-right md:table-cell' },
        cell: ({ row }) => (
            <div className="text-right">
                <WorkDone
                    cents={row.original.work_done_cents ?? 0}
                    unpriced={row.original.unpriced}
                    className="font-medium"
                />
            </div>
        ),
    },
];
