import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { DailyCalls, FunnelCard, GrantsCard, OverviewStats } from '@/admin/features/platform/overview-cards';
import { GrantDialog } from '@/admin/features/platform/grant-dialog';
import { tenantColumns } from '@/admin/features/platform/tenant-columns';
import type { Overview, Tenant } from '@/admin/features/platform/types';
import { Shell } from '@/admin/layouts/shell';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { DataTable } from '@/admin/patterns/data-table';
import { Button } from '@/admin/ui/button';
import { SegmentedControl } from '@/admin/ui/segmented-control';

/** The Estimate API from the team's side: money in and out, how far each account has come, and the account actions. */
export default function PlatformIndex(overview: Overview): React.ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();
    const [granting, setGranting] = React.useState<Tenant | null>(null);

    const setStatus = async (tenant: Tenant, status: 'active' | 'suspended'): Promise<void> => {
        const suspending = status === 'suspended';
        const ok = await confirm({
            title: suspending ? `Suspend ${tenant.name}` : `Activate ${tenant.name}`,
            description: suspending
                ? 'Its keys stop working until you activate it again. Its credits stay.'
                : 'Its keys start working right away.',
            confirmLabel: suspending ? 'Suspend' : 'Activate',
            variant: suspending ? 'danger' : 'info',
        });
        if (ok)
            router.post(
                `/dashboard/v2/platform/tenants/${String(tenant.id)}/status`,
                { status },
                { preserveScroll: true },
            );
    };

    return (
        <Shell
            title="Estimate API"
            subtitle={`Accounts, what they paid and what they cost, over the last ${String(overview.days)} days.`}
            actions={
                <div className="flex flex-wrap items-center gap-2">
                    <SegmentedControl
                        aria-label="Days shown"
                        options={overview.windows.map((d) => ({ value: String(d), label: `${String(d)} days` }))}
                        value={String(overview.days)}
                        onChange={(days) => {
                            router.get('/dashboard/v2/platform', { days }, { preserveScroll: true });
                        }}
                    />
                    <Button asChild variant="outline">
                        <Link href="/dashboard/v2/platform/anomalies">Key anomalies</Link>
                    </Button>
                </div>
            }
        >
            <Head title="Estimate API" />
            <OverviewStats totals={overview.totals} days={overview.days} />
            <FunnelCard stages={overview.totals.stages} />
            <DailyCalls series={overview.series} />
            <DataTable
                toolbar={<h2 className="text-sm font-semibold text-[hsl(var(--v2-fg))]">Accounts</h2>}
                csvFilename="estimate-api-accounts.csv"
                columns={tenantColumns({ grant: setGranting, setStatus: (t, s) => void setStatus(t, s) })}
                rows={overview.tenants}
                rowKey={(t) => t.id}
                searchable={false}
                emptyIcon={Users}
                emptyTitle="No accounts yet"
                emptyDescription="Accounts show here once someone opens one in the portal or the team adds one."
            />
            <GrantsCard grants={overview.grants} />
            <GrantDialog
                tenant={granting}
                creditCents={overview.creditCents}
                onClose={() => {
                    setGranting(null);
                }}
            />
            {ConfirmDialog}
        </Shell>
    );
}
