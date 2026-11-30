import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { UserCheck } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { DataTable } from '@/admin/patterns/data-table';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { columnsFor } from '@/admin/features/contractors/columns';
import { toggleActive } from '@/admin/lib/toggle-active';
import type { ContractorsProps } from '@/admin/features/contractors/types';

function ListFilters({
    filters,
    tiers,
    pending_count,
}: Pick<ContractorsProps, 'filters' | 'pending_count'> & {
    tiers: NonNullable<ContractorsProps['tiers']>;
}): ReactElement {
    return (
        <div className="flex flex-wrap items-center gap-2">
            <Select
                className="w-36"
                value={filters.tier ?? ''}
                onChange={(e) => {
                    router.get(
                        '/dashboard/v2/contractors',
                        { q: filters.q ?? '', tier: e.target.value, sort: filters.sort ?? '' },
                        { preserveState: true, preserveScroll: true, replace: true },
                    );
                }}
                aria-label="Filter by tier"
            >
                <option value="">All tiers</option>
                {tiers.map((t) => (
                    <option key={t.value} value={t.value}>
                        {t.label}
                    </option>
                ))}
            </Select>
            <Select
                className="w-32"
                value={filters.sort ?? 'latest'}
                onChange={(e) => {
                    router.get(
                        '/dashboard/v2/contractors',
                        { q: filters.q ?? '', tier: filters.tier ?? '', sort: e.target.value },
                        { preserveState: true, preserveScroll: true, replace: true },
                    );
                }}
                aria-label="Sort"
            >
                <option value="latest">Newest</option>
                <option value="xp">Top XP</option>
            </Select>
            {pending_count > 0 ? (
                <Button variant="outline" size="sm" asChild>
                    <Link href="/dashboard/v2/pending-contractors">
                        <UserCheck className="size-3.5" />
                        {pending_count} pending approval{pending_count === 1 ? '' : 's'}
                    </Link>
                </Button>
            ) : (
                <Button variant="ghost" size="sm" asChild>
                    <Link href="/dashboard/v2/pending-contractors">Pending approvals</Link>
                </Button>
            )}
        </div>
    );
}

export default function ContractorsIndex({
    contractors,
    filters,
    tiers = [],
    pending_count,
}: ContractorsProps): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();
    const columns = columnsFor((c) => {
        void toggleActive(c, confirm);
    });
    return (
        <>
            <Head title="Contractors" />
            {ConfirmDialog}
            <Shell
                breadcrumbs={[{ label: 'Contractors' }]}
                title="Contractors"
                actions={
                    <div className="flex flex-wrap items-center gap-3">
                        <ListFilters filters={filters} tiers={tiers} pending_count={pending_count} />
                        <Button asChild>
                            <Link href="/dashboard/v2/contractors/new">Add a contractor</Link>
                        </Button>
                    </div>
                }
            >
                <DataTable
                    columns={columns}
                    rows={contractors.data}
                    meta={contractors.meta}
                    rowKey={(c) => c.id}
                    basePath="/dashboard/v2/contractors"
                    onRowClick={(c) => {
                        router.visit(`/dashboard/v2/contractors/${String(c.id)}`);
                    }}
                    emptyTitle="No contractors"
                    csvFilename="contractors.csv"
                />
            </Shell>
        </>
    );
}
