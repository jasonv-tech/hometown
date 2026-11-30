import { Head, Link, router } from '@inertiajs/react';
import { useState, type ReactElement } from 'react';
import { ShieldCheck, Clock, CheckCircle2, XCircle, FileText } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { StatCard } from '@/admin/patterns/stat-card';
import { Badge } from '@/admin/ui/badge';
import { Input } from '@/admin/ui/input';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { formatRelative } from '@/admin/lib/formatters';
import { VERIFICATION, type VerificationStatus } from '@/admin/features/verifications/types';

interface Contractor {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    contractor_verification_status: VerificationStatus;
    verification_documents_count: number;
    verification_submitted_at: string | null;
    companies?: { id: number; name: string }[];
}

interface Stats {
    under_review: number;
    verified: number;
    rejected: number;
    pending_profile_changes: number;
}

interface Filters {
    status: VerificationStatus | 'all';
    q: string;
}

interface Props {
    contractors: {
        data: Contractor[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    stats: Stats;
    filters: Filters;
}

const STATUS_TABS: { value: Filters['status']; label: string }[] = [
    { value: 'under_review', label: 'Under review' },
    { value: 'verified', label: 'Verified' },
    { value: 'rejected', label: 'Rejected' },
    { value: 'unverified', label: 'Unverified' },
];

function StatusBadge({ status }: { status: VerificationStatus }): ReactElement {
    const cfg = VERIFICATION[status];
    return <Badge tone={cfg.tone}>{cfg.label}</Badge>;
}

const COLUMNS: Column<Contractor>[] = [
    {
        key: 'name',
        header: 'Contractor',
        render: (row) => (
            <Link href={`/dashboard/v2/verifications/${String(row.id)}`} className="block hover:underline">
                <div className="font-medium text-[hsl(var(--v2-fg))]">
                    {[row.first_name, row.last_name].filter(Boolean).join(' ').trim() || row.email}
                </div>
                <div className="mt-0.5 text-xs text-[hsl(var(--v2-fg-muted))]">{row.email}</div>
            </Link>
        ),
    },
    {
        key: 'company',
        header: 'Company',
        render: (row) => <span className="text-sm text-[hsl(var(--v2-fg))]">{row.companies?.[0]?.name ?? '—'}</span>,
    },
    {
        key: 'docs',
        header: 'Documents',
        render: (row) => (
            <Badge tone="neutral">
                <FileText className="size-3" /> {row.verification_documents_count}
            </Badge>
        ),
    },
    {
        key: 'status',
        header: 'Status',
        render: (row) => <StatusBadge status={row.contractor_verification_status} />,
    },
    {
        key: 'submitted',
        header: 'Submitted',
        render: (row) => (
            <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                {row.verification_submitted_at ? formatRelative(row.verification_submitted_at) : '—'}
            </span>
        ),
    },
];

function emptyText(filters: Filters): { title: string; description: string } {
    if (filters.q) return { title: 'Nobody matches that search', description: 'Try a name or an email.' };
    if (filters.status === 'under_review') {
        return { title: 'Nobody waiting for review', description: 'When a pro uploads documents, they show up here.' };
    }
    return { title: 'Nobody here', description: 'No pros are in this group right now.' };
}

function QueueStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">
            <StatCard label="Under review" value={stats.under_review} icon={Clock} tone="warning" />
            <StatCard label="Verified" value={stats.verified} icon={CheckCircle2} tone="success" />
            <StatCard label="Rejected" value={stats.rejected} icon={XCircle} tone="destructive" />
            <StatCard
                label="Pending profile changes"
                value={stats.pending_profile_changes}
                icon={ShieldCheck}
                tone="info"
                hint={
                    <Link
                        href="/dashboard/v2/verifications/profile-changes"
                        className="text-xs font-medium text-[hsl(var(--v2-fg))] hover:underline"
                    >
                        Open queue →
                    </Link>
                }
            />
        </div>
    );
}

function FilterBar({ filters }: { filters: Filters }): ReactElement {
    const [q, setQ] = useState(filters.q);

    const setStatus = (status: Filters['status']): void => {
        router.get('/dashboard/v2/verifications', { status, q }, { preserveScroll: true, preserveState: true });
    };

    const setQuery = (next: string): void => {
        setQ(next);
        router.get(
            '/dashboard/v2/verifications',
            { status: filters.status, q: next },
            { preserveScroll: true, preserveState: true, replace: true },
        );
    };

    return (
        <div className="mt-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <SegmentedControl aria-label="Status" value={filters.status} onChange={setStatus} options={STATUS_TABS} />
            <Input
                value={q}
                onChange={(e) => {
                    setQuery(e.target.value);
                }}
                placeholder="Search by name or email…"
                className="md:w-72"
            />
        </div>
    );
}

export default function VerificationsIndex({ contractors, stats, filters }: Props): ReactElement {
    const empty = emptyText(filters);
    return (
        <>
            <Head title="Verifications" />
            <Shell breadcrumbs={[{ label: 'Verifications' }]} title="Verifications">
                <QueueStats stats={stats} />
                <FilterBar filters={filters} />
                <div className="mt-4">
                    <DataTable
                        // The page has its own search above; a second box inside the table repeated it.
                        searchable={false}
                        columns={COLUMNS}
                        rows={contractors.data}
                        rowKey={(row) => row.id}
                        meta={contractors.meta}
                        basePath="/dashboard/v2/verifications"
                        emptyIcon={ShieldCheck}
                        emptyTitle={empty.title}
                        emptyDescription={empty.description}
                    />
                </div>
            </Shell>
        </>
    );
}
