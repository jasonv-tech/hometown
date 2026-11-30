import type { ReactElement } from 'react';
import { useState } from 'react';
import { Share2, Clock, Check, Plus } from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { Button } from '@/components/ui/button';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { usePageProps } from '@/hooks/usePageProps';
import { toastXp } from '@/hooks/useXpToast';
import type { PortalPageProps } from '@/types/user';
import { Commissions } from '@/web/components/referrals/Commissions';
import { PassJobDrawer } from '@/web/components/referrals/PassJobDrawer';
import { ReferralGrid } from '@/web/components/referrals/ReferralGrid';
import { referralAction } from '@/web/components/referrals/requests';
import type { Appt, Connection, Referral, Settlement, Stats } from '@/web/components/referrals/types';

function ReferralStats({ stats, available }: { stats: Stats; available: number }): ReactElement {
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <KpiStatCard label="Passed total" value={stats.passed_count} icon={Share2} accentColor="indigo" />
                <KpiStatCard label="Open right now" value={stats.open_count} icon={Clock} accentColor="amber" />
                <KpiStatCard label="Claimed by you" value={stats.claimed_count} icon={Check} accentColor="emerald" />
                <KpiStatCard label="Available" value={available} icon={Plus} accentColor="sky" sub="ready to claim" />
            </div>
        </motion.div>
    );
}

interface TabsProps {
    available: Referral[];
    passing: Referral[];
    history: Referral[];
    settlements: Settlement[];
    onAccept: (r: Referral) => void;
    onCancel: (r: Referral) => void;
}

function ReferralTabs({ available, passing, history, settlements, onAccept, onCancel }: TabsProps): ReactElement {
    return (
        <Tabs defaultValue="available">
            <TabsList>
                <TabsTrigger value="available">
                    Available <span className="text-muted-foreground tabular-nums">{available.length}</span>
                </TabsTrigger>
                <TabsTrigger value="passing">
                    Passing <span className="text-muted-foreground tabular-nums">{passing.length}</span>
                </TabsTrigger>
                <TabsTrigger value="history">
                    History <span className="text-muted-foreground tabular-nums">{history.length}</span>
                </TabsTrigger>
                <TabsTrigger value="commissions">
                    Commissions <span className="text-muted-foreground tabular-nums">{settlements.length}</span>
                </TabsTrigger>
            </TabsList>

            <TabsContent value="available" className="mt-6">
                <ReferralGrid
                    referrals={available}
                    empty={{
                        title: 'No jobs to claim',
                        description: 'When a pro in your network passes one, it shows up here.',
                    }}
                >
                    {(r) => (
                        <Button
                            size="sm"
                            onClick={() => {
                                onAccept(r);
                            }}
                            disabled={r.status !== 'open'}
                        >
                            Claim
                        </Button>
                    )}
                </ReferralGrid>
            </TabsContent>

            <TabsContent value="passing" className="mt-6">
                <ReferralGrid
                    referrals={passing}
                    empty={{
                        title: 'You aren’t passing any jobs',
                        description: 'Pass a job you can’t take to your network, and you can follow it here.',
                    }}
                >
                    {(r) =>
                        r.status === 'open' ? (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    onCancel(r);
                                }}
                            >
                                Cancel
                            </Button>
                        ) : (
                            <StatusBadge status={r.status} size="sm" />
                        )
                    }
                </ReferralGrid>
            </TabsContent>

            <TabsContent value="history" className="mt-6">
                <ReferralGrid
                    referrals={history}
                    empty={{
                        title: 'Nothing in your history yet',
                        description: 'Jobs you passed or took show up here once they’re settled.',
                    }}
                />
            </TabsContent>

            <TabsContent value="commissions" className="mt-6">
                <Commissions settlements={settlements} />
            </TabsContent>
        </Tabs>
    );
}

export default function ContractorReferralsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const initialPassing = usePageProps<Referral[]>('passing', []);
    const initialAvailable = usePageProps<Referral[]>('available', []);
    const history = usePageProps<Referral[]>('history', []);
    const stats = usePageProps<Stats>('stats', { passed_count: 0, claimed_count: 0, open_count: 0 });
    const appointments = usePageProps<Appt[]>('appointments', []);
    const settlements = usePageProps<Settlement[]>('settlements', []);
    const connections = usePageProps<Connection[]>('connections', []);
    const preselectedRecipient = usePageProps<Connection | null>('preselectedRecipient', null);

    const [passing, setPassing] = useState<Referral[]>(initialPassing);
    const [available, setAvailable] = useState<Referral[]>(initialAvailable);
    const [open, setOpen] = useState(preselectedRecipient !== null);

    const accept = async (r: Referral): Promise<void> => {
        const reply = await referralAction(r.id, 'accept');
        if (!reply) return;
        setAvailable((prev) => prev.filter((x) => x.id !== r.id));
        toastXp(reply);
    };
    const cancel = async (r: Referral): Promise<void> => {
        if (!(await referralAction(r.id, 'cancel'))) return;
        setPassing((prev) => prev.map((x) => (x.id === r.id ? { ...x, status: 'cancelled' } : x)));
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-referrals"
            eyebrow="GROWTH"
            title="Referrals"
            subtitle="Pass jobs you can't take; claim ones others are passing."
            actions={
                <Button
                    onClick={() => {
                        setOpen(true);
                    }}
                    disabled={appointments.length === 0}
                    title={
                        appointments.length === 0
                            ? 'No appointments available to pass. Only scheduled jobs you have not accepted yet can be handed off.'
                            : undefined
                    }
                >
                    <Plus className="h-4 w-4" />
                    {/* No count inside the button: a bare number read as nothing; the drawer lists the jobs. */}
                    Pass a job
                </Button>
            }
        >
            <ReferralStats stats={stats} available={available.length} />

            <ReferralTabs
                available={available}
                passing={passing}
                history={history}
                settlements={settlements}
                onAccept={(r) => void accept(r)}
                onCancel={(r) => void cancel(r)}
            />

            <PassJobDrawer
                open={open}
                onOpenChange={setOpen}
                appointments={appointments}
                connections={connections}
                recipientId={preselectedRecipient?.id ?? null}
                onPassed={(referral) => {
                    setPassing((prev) => [referral, ...prev]);
                    setOpen(false);
                }}
            />
        </PageShell>
    );
}
