import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle, Clock, Inbox } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { StatCard } from '@/admin/patterns/stat-card';
import { Badge } from '@/admin/ui/badge';
import { formatRelative } from '@/admin/lib/formatters';
import { prettyPriority, prettyStatus } from '@/admin/features/support/labels';

interface Ticket {
    id: number;
    subject: string;
    status: string;
    priority: string;
    user: { first_name: string; last_name: string; email: string } | null;
    updated_at: string;
}

interface Props {
    /** Over every ticket, by status. */
    counts: { open: number; in_progress: number; done: number };
    tickets: { data: Ticket[]; meta: { current_page: number; last_page: number; per_page: number; total: number } };
    filters: { q?: string; status?: string };
}

const STATUS_TONE: Record<string, 'success' | 'warning' | 'destructive' | 'primary' | 'neutral'> = {
    open: 'warning',
    pending: 'warning',
    replied: 'primary',
    resolved: 'success',
    closed: 'neutral',
};

const PRIORITY_TONE: Record<string, 'destructive' | 'warning' | 'neutral' | 'info'> = {
    urgent: 'destructive',
    high: 'warning',
    medium: 'neutral',
    low: 'info',
};

const PRIORITY_DOT: Record<string, string> = {
    urgent: 'bg-[hsl(var(--v2-destructive))]',
    high: 'bg-[hsl(var(--v2-warning))]',
    medium: 'bg-amber-400',
    low: 'bg-[hsl(var(--v2-info))]',
};

function Priority({ priority }: { priority: string }): ReactElement {
    if (!priority) return <span className="text-[hsl(var(--v2-fg-muted))]">—</span>;
    return (
        <span className="inline-flex items-center gap-1.5">
            <span
                className={`inline-block size-2 rounded-full ${PRIORITY_DOT[priority] ?? 'bg-[hsl(var(--v2-fg-muted))]'}`}
            />
            <Badge tone={PRIORITY_TONE[priority] ?? 'neutral'}>{prettyPriority(priority)}</Badge>
        </span>
    );
}

const COLUMNS: Column<Ticket>[] = [
    {
        key: 'subject',
        header: 'Subject',
        render: (t) => (
            <Link
                href={`/dashboard/v2/support/${String(t.id)}`}
                className="font-medium text-[hsl(var(--v2-fg))] transition-colors hover:text-[hsl(var(--v2-fg))] hover:underline"
            >
                {t.subject}
            </Link>
        ),
    },
    { key: 'user', header: 'From', render: (t) => (t.user ? `${t.user.first_name} ${t.user.last_name}` : '—') },
    {
        key: 'status',
        header: 'Status',
        render: (t) => <Badge tone={STATUS_TONE[t.status] ?? 'neutral'}>{prettyStatus(t.status)}</Badge>,
    },
    { key: 'priority', header: 'Priority', render: (t) => <Priority priority={t.priority} /> },
    { key: 'updated', header: 'Updated', align: 'right', render: (t) => formatRelative(t.updated_at) },
];

function TicketCounts({ total, counts }: { total: number; counts: Props['counts'] }): ReactElement {
    return (
        <div className="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Total" value={total} icon={Inbox} tone="primary" hint="All tickets" />
            <StatCard
                label="Open"
                value={counts.open}
                icon={AlertTriangle}
                tone="warning"
                hint="Waiting for our answer"
            />
            <StatCard
                label="In progress"
                value={counts.in_progress}
                icon={Clock}
                tone="info"
                hint="We answered, waiting on them"
            />
            <StatCard
                label="Resolved"
                value={counts.done}
                icon={CheckCircle}
                tone="success"
                hint="Resolved or closed"
            />
        </div>
    );
}

export default function SupportIndex({ tickets, filters, counts }: Props): ReactElement {
    return (
        <>
            <Head title="Support" />
            <Shell breadcrumbs={[{ label: 'Support' }]} title="Support tickets">
                {/* No row of zeros over an empty list. */}
                {tickets.meta.total > 0 || counts.open + counts.in_progress + counts.done > 0 ? (
                    <TicketCounts total={tickets.meta.total} counts={counts} />
                ) : null}

                <DataTable
                    columns={COLUMNS}
                    rows={tickets.data}
                    meta={tickets.meta}
                    rowKey={(t) => t.id}
                    basePath="/dashboard/v2/support"
                    onSearch={(q) => {
                        router.get(
                            '/dashboard/v2/support',
                            { q, status: filters.status },
                            { preserveState: true, preserveScroll: true, replace: true },
                        );
                    }}
                    emptyIcon={Inbox}
                    emptyTitle={
                        filters.status && filters.status !== 'all' ? 'No tickets with this status' : 'No tickets yet'
                    }
                    emptyDescription="When a customer or a pro writes to support, the ticket shows up here."
                />
            </Shell>
        </>
    );
}
