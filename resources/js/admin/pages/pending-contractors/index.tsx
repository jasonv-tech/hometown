import type { ReactElement } from 'react';
import { Head, router } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable } from '@/admin/patterns/data-table';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import { columnsFor } from '@/admin/features/approvals/pending/columns';
import { queueActions } from '@/admin/features/approvals/pending/queueActions';
import type { PendingProps, Show } from '@/admin/features/approvals/pending/types';

const pros = (n: number): string => (n === 1 ? '1 pro is' : `${String(n)} pros are`);

/** The empty text says what the other segment holds, not "nobody" while pros wait there. */
function emptyText(show: Show, counts: PendingProps['counts']): { title: string; description: string } {
    if (show === 'ready') {
        return {
            title: 'Nobody is ready yet',
            description:
                counts.missing > 0
                    ? `${pros(counts.missing)} still setting up. You can remind them under Still setting up.`
                    : 'A new sign-up shows up here as soon as they start their profile.',
        };
    }
    if (show === 'missing') {
        return {
            title: 'Nobody is still setting up',
            description:
                counts.ready > 0
                    ? `${pros(counts.ready)} ready to approve.`
                    : 'A new sign-up shows up here as soon as they start their profile.',
        };
    }
    return { title: 'Nobody waiting', description: 'A new sign-up shows up here as soon as they start their profile.' };
}

export default function PendingContractors({ contractors, counts, filters }: PendingProps): ReactElement {
    const show: Show = filters.show ?? 'all';
    const setShow = (value: Show): void => {
        router.get(
            '/dashboard/v2/pending-contractors',
            { ...(filters.q ? { q: filters.q } : {}), ...(value === 'all' ? {} : { show: value }) },
            { preserveState: true, replace: true },
        );
    };
    const { confirm, ask, ConfirmDialog } = useConfirm();
    const columns = columnsFor(queueActions({ confirm, ask }));
    const empty = emptyText(show, counts);

    return (
        <>
            <Head title="Pending approvals" />
            {ConfirmDialog}
            <Shell
                breadcrumbs={[{ label: 'Pending approvals' }]}
                title="Pending approvals"
                subtitle={
                    counts.ready + counts.missing > 0
                        ? `${String(counts.ready)} ready to approve, ${String(counts.missing)} still setting up. A pro is ready with a complete profile and an ID to check.`
                        : 'Nobody is waiting. New sign-ups show up here.'
                }
            >
                <SegmentedControl
                    aria-label="Show"
                    className="mb-4"
                    value={show}
                    onChange={setShow}
                    options={[
                        { value: 'all', label: 'All', count: counts.ready + counts.missing },
                        { value: 'ready', label: 'Ready to approve', count: counts.ready },
                        { value: 'missing', label: 'Still setting up', count: counts.missing },
                    ]}
                />
                <DataTable
                    columns={columns}
                    rows={contractors.data}
                    meta={contractors.meta}
                    rowKey={(c) => c.id}
                    basePath="/dashboard/v2/pending-contractors"
                    onRowClick={(c) => {
                        router.visit(`/dashboard/v2/pending-contractors/${String(c.id)}`);
                    }}
                    emptyTitle={empty.title}
                    emptyDescription={empty.description}
                />
            </Shell>
        </>
    );
}
