import { useCallback, useState, type ReactElement } from 'react';
import { Link2, Users, Clock, CheckCircle2, XCircle } from 'lucide-react';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { PageShell } from '@/components/layouts/PageShell';
import { DataTable } from '@/components/ui/DataTable';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { tableColumns } from '@/web/components/invites/columns';
import { InviteForm } from '@/web/components/invites/InviteForm';
import { fetchInvites } from '@/web/components/invites/requests';
import type { InviteRow, Stats } from '@/web/components/invites/types';

function InviteStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
            {/* The table's words: the app makes the links, and the pro shares them. */}
            <KpiStatCard label="Created" value={stats.total} icon={Users} accentColor="slate" />
            <KpiStatCard
                label="Pending"
                value={stats.pending}
                icon={Clock}
                accentColor={stats.pending > 0 ? 'amber' : 'slate'}
            />
            <KpiStatCard label="Accepted" value={stats.accepted} icon={CheckCircle2} accentColor="emerald" />
            <KpiStatCard
                label="Expired"
                value={stats.expired}
                icon={XCircle}
                accentColor={stats.expired > 0 ? 'rose' : 'slate'}
            />
        </div>
    );
}

export default function ContractorInvites({ user, profileContext }: PortalPageProps): ReactElement {
    const initialInvites = usePageProps<InviteRow[]>('invites', []);
    const initialStats = usePageProps<Stats>('stats', {
        total: 0,
        pending: 0,
        accepted: 0,
        expired: 0,
    });
    const [invites, setInvites] = useState(initialInvites);
    const [stats, setStats] = useState(initialStats);

    const [showForm, setShowForm] = useState(() => new URLSearchParams(window.location.search).get('new') === '1');
    const close = useCallback(() => {
        setShowForm(false);
    }, []);

    // The list comes back from the server, so its status and dates are the server's, and the page does not reload
    // under the toast.
    const refresh = async (): Promise<void> => {
        setShowForm(false);
        try {
            const data = await fetchInvites();
            if (!data) return;
            setInvites(data.invites);
            setStats(data.stats);
        } catch {
            // The invite exists either way; the list catches up on the next visit.
        }
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-invites"
            eyebrow="CRM"
            title="Customer invites"
            subtitle="Create a link for a customer. When they create an account or sign in with it, they see the quotes, appointments, and invoices you send them."
            breadcrumbs={[{ label: 'Dashboard', href: '/portal/contractor' }, { label: 'Invites' }]}
            actions={
                <Button
                    onClick={() => {
                        setShowForm(true);
                    }}
                >
                    <Link2 className="h-4 w-4" />
                    Invite a customer
                </Button>
            }
        >
            {showForm ? <InviteForm onClose={close} onCreated={refresh} /> : null}

            <InviteStats stats={stats} />

            {/* Table: DataTable draws its own search and border (as on Quotes). */}
            <section aria-labelledby="all-invites">
                <h2 id="all-invites" className="text-base font-semibold text-foreground">
                    All invites
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    Each link works for one customer and expires 30 days after you create it.
                </p>
                <DataTable
                    className="mt-4"
                    tableClassName="min-w-0 sm:min-w-[640px]"
                    columns={tableColumns}
                    data={invites}
                    searchableKey="first_name"
                    searchPlaceholder="Search by name…"
                    emptyTitle="No invites yet"
                    emptyDescription="Create a link for a customer, then send it to them by text or email."
                    pageSize={10}
                />
            </section>
        </PageShell>
    );
}
