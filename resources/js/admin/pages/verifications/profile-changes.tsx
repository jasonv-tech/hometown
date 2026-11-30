import { Head, Link, router } from '@inertiajs/react';
import { useState, type ReactElement } from 'react';
import { CheckCircle2, XCircle, ArrowLeft, FileEdit } from 'lucide-react';
import { toast } from 'sonner';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Button } from '@/admin/ui/button';
import { Badge } from '@/admin/ui/badge';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { formatRelative } from '@/admin/lib/formatters';
import { RejectForm } from '@/admin/features/verifications/RejectForm';

type ChangeStatus = 'pending' | 'approved' | 'rejected' | 'cancelled';

interface ChangeRequest {
    id: number;
    user_id: number;
    target_table: string;
    target_id: number;
    field_diffs: Record<string, { from: string | number | null; to: string | number | null }>;
    status: ChangeStatus;
    requested_at: string | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    user?: { id: number; first_name: string; last_name: string; email: string } | null;
}

interface Props {
    requests: {
        data: ChangeRequest[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    filters: { status: ChangeStatus | 'all' };
}

const STATUS_TABS: { value: ChangeStatus | 'all'; label: string }[] = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: 'rejected', label: 'Rejected' },
    { value: 'cancelled', label: 'Cancelled' },
];

const approve = (req: ChangeRequest): void => {
    router.post(
        `/dashboard/v2/verifications/profile-changes/${String(req.id)}/approve`,
        {},
        { preserveScroll: true, onSuccess: () => toast.success('Change applied.') },
    );
};

/** What the pro asked to change, from the old value to the new one. */
function Diffs({ diffs }: { diffs: ChangeRequest['field_diffs'] }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-surface-2))] p-3">
            {Object.entries(diffs).map(([field, diff]) => (
                <div
                    key={field}
                    className="grid grid-cols-1 gap-1 border-b border-[hsl(var(--v2-border))] py-2 last:border-b-0 sm:grid-cols-3"
                >
                    <p className="text-xs font-semibold text-[hsl(var(--v2-fg))]">{field.replace(/_/g, ' ')}</p>
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        <span className="text-[hsl(var(--v2-destructive-fg))] line-through">
                            {String(diff.from ?? '—')}
                        </span>
                    </p>
                    <p className="text-xs text-[hsl(var(--v2-fg))]">
                        <span className="font-semibold text-[hsl(var(--v2-success-fg))]">{String(diff.to ?? '—')}</span>
                    </p>
                </div>
            ))}
        </div>
    );
}

function RequestCard({
    req,
    rejecting,
    onToggleReject,
}: {
    req: ChangeRequest;
    rejecting: boolean;
    onToggleReject: () => void;
}): ReactElement {
    return (
        <Card>
            <CardHeader className="flex flex-row items-start justify-between gap-3">
                <div>
                    <CardTitle className="text-base">
                        {req.user ? `${req.user.first_name} ${req.user.last_name}` : `User #${String(req.user_id)}`}
                    </CardTitle>
                    <CardDescription>
                        {req.target_table} #{req.target_id} · requested{' '}
                        {req.requested_at ? formatRelative(req.requested_at) : '—'}
                    </CardDescription>
                </div>
                <StatusBadge status={req.status} />
            </CardHeader>
            <CardContent>
                <Diffs diffs={req.field_diffs} />
                {req.rejection_reason ? (
                    <p className="mt-2 rounded-[var(--v2-radius-sm)] bg-[hsl(var(--v2-destructive-soft))] px-3 py-2 text-xs text-[hsl(var(--v2-destructive-fg))]">
                        <strong>Rejected:</strong> {req.rejection_reason}
                    </p>
                ) : null}
                {req.status === 'pending' ? (
                    <div className="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                        <Button
                            size="sm"
                            variant="outline"
                            className="text-[hsl(var(--v2-destructive-fg))]"
                            onClick={() => {
                                onToggleReject();
                            }}
                        >
                            <XCircle className="size-3.5" />
                            Reject
                        </Button>
                        <Button
                            size="sm"
                            onClick={() => {
                                approve(req);
                            }}
                        >
                            <CheckCircle2 className="size-3.5" />
                            Approve
                        </Button>
                    </div>
                ) : null}
                {rejecting ? (
                    <RejectForm
                        url={`/dashboard/v2/verifications/profile-changes/${String(req.id)}/reject`}
                        placeholder="That name doesn’t match your license. Use the name on your license and send it again."
                        rows={3}
                        onClose={onToggleReject}
                    />
                ) : null}
            </CardContent>
        </Card>
    );
}

export default function ProfileChanges({ requests, filters }: Props): ReactElement {
    const [openReject, setOpenReject] = useState<number | null>(null);
    const setStatus = (status: ChangeStatus | 'all'): void => {
        router.get(
            '/dashboard/v2/verifications/profile-changes',
            { status },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <>
            <Head title="Profile change requests" />
            <Shell
                breadcrumbs={[
                    { label: 'Verifications', href: '/dashboard/v2/verifications' },
                    { label: 'Profile changes' },
                ]}
                title="Profile change requests"
            >
                <div className="mb-4">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/dashboard/v2/verifications" className="gap-1.5">
                            <ArrowLeft className="size-3.5" />
                            Verification queue
                        </Link>
                    </Button>
                </div>
                <SegmentedControl
                    aria-label="Status"
                    className="mb-4"
                    value={filters.status}
                    onChange={setStatus}
                    options={STATUS_TABS}
                />
                {requests.data.length === 0 ? (
                    <EmptyState
                        icon={FileEdit}
                        title="No change requests here"
                        description="When a verified pro changes their business name or other checked details, the request waits here for the team."
                    />
                ) : (
                    <div className="space-y-3">
                        {requests.data.map((req) => (
                            <RequestCard
                                key={req.id}
                                req={req}
                                rejecting={openReject === req.id}
                                onToggleReject={() => {
                                    setOpenReject(openReject === req.id ? null : req.id);
                                }}
                            />
                        ))}
                    </div>
                )}
            </Shell>
        </>
    );
}

function StatusBadge({ status }: { status: ChangeStatus }): ReactElement {
    if (status === 'approved') return <Badge tone="success">Approved</Badge>;
    if (status === 'rejected') return <Badge tone="destructive">Rejected</Badge>;
    if (status === 'cancelled') return <Badge tone="neutral">Cancelled</Badge>;
    return <Badge tone="warning">Pending</Badge>;
}
