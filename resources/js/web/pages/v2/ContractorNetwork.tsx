import { useState, type ReactElement } from 'react';
import { UserPlus, Check, Users } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { usePageProps } from '@/hooks/usePageProps';
import { toastXp } from '@/hooks/useXpToast';
import type { PortalPageProps } from '@/types/user';
import ConnectionsTab from '@/web/components/network/ConnectionsTab';
import DirectoryTab from '@/web/components/network/DirectoryTab';
import InviteByEmailPanel from '@/web/components/network/InviteByEmailPanel';
import ReceivedTab from '@/web/components/network/ReceivedTab';
import { acceptInvite, inviteFromDirectory } from '@/web/components/network/requests';
import type { Connection, Contact, Invite, Stats } from '@/web/components/network/types';

function NetworkKpis({ stats, directorySize }: { stats: Stats; directorySize: number }): ReactElement {
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <KpiStatCard label="Connected" value={stats.accepted} icon={Users} accentColor="indigo" />
                <KpiStatCard label="Invites sent" value={stats.pending_sent} icon={UserPlus} accentColor="amber" />
                <KpiStatCard
                    label="Invites received"
                    value={stats.pending_received}
                    icon={Check}
                    accentColor="emerald"
                />
                <KpiStatCard
                    label="Directory"
                    value={directorySize}
                    icon={Users}
                    accentColor="sky"
                    sub="pros available"
                />
            </div>
        </motion.div>
    );
}

/** Connections and invites as the pro changes them, with the one row being sent. */
function useNetwork() {
    const [connections, setConnections] = useState<Connection[]>(usePageProps<Connection[]>('connections', []));
    const [received, setReceived] = useState<Invite[]>(usePageProps<Invite[]>('invites-received', []));
    const [busy, setBusy] = useState<number | null>(null);

    const run = async (id: number, work: () => Promise<void>): Promise<void> => {
        setBusy(id);
        try {
            await work();
        } finally {
            setBusy(null);
        }
    };
    const invite = (pro: Contact): void => {
        void run(pro.id, async () => {
            const connection = await inviteFromDirectory(pro.id);
            if (connection) setConnections((prev) => [connection, ...prev]);
        });
    };
    const accept = (id: number): void => {
        void run(id, async () => {
            const reply = await acceptInvite(id);
            if (!reply?.connection) return;
            const { connection } = reply;
            setReceived((prev) => prev.filter((x) => x.id !== id));
            setConnections((prev) => [connection, ...prev]);
            toastXp(reply);
        });
    };
    const connectedIds = new Set(connections.flatMap((c) => (c.contact ? [c.contact.id] : [])));
    return { connections, received, busy, connectedIds, invite, accept };
}

export default function ContractorNetworkV2({ user, profileContext }: PortalPageProps): ReactElement {
    const [tab, setTab] = useState('connections');
    const directory = usePageProps<Contact[]>('directory', []);
    const stats = usePageProps<Stats>('stats', { accepted: 0, pending_sent: 0, pending_received: 0 });
    const network = useNetwork();

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-network"
            eyebrow="GROWTH"
            title="Network"
            subtitle="Other pros you trust and work with."
        >
            <NetworkKpis stats={stats} directorySize={directory.length} />
            <Tabs value={tab} onValueChange={setTab}>
                <TabsList>
                    <TabsTrigger value="connections">Connected</TabsTrigger>
                    <TabsTrigger value="received">
                        Received <span className="text-muted-foreground tabular-nums">{network.received.length}</span>
                    </TabsTrigger>
                    <TabsTrigger value="directory">Directory</TabsTrigger>
                    <TabsTrigger value="invite">Invite by email</TabsTrigger>
                </TabsList>
                <TabsContent value="connections" className="mt-6">
                    <ConnectionsTab
                        connections={network.connections}
                        onBrowse={() => {
                            setTab('directory');
                        }}
                    />
                </TabsContent>
                <TabsContent value="received" className="mt-6">
                    <ReceivedTab received={network.received} busy={network.busy} onAccept={network.accept} />
                </TabsContent>
                <TabsContent value="directory" className="mt-6">
                    <DirectoryTab
                        directory={directory}
                        connectedIds={network.connectedIds}
                        busy={network.busy}
                        onInvite={network.invite}
                    />
                </TabsContent>
                <TabsContent value="invite" className="mt-6">
                    <InviteByEmailPanel />
                </TabsContent>
            </Tabs>
        </PageShell>
    );
}
