import { useState, type ReactElement } from 'react';
import { Star, PenLine, MessageSquare, TrendingUp } from 'lucide-react';
import { motion } from 'framer-motion';
import { listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import EmptyState from '@/components/ui/EmptyState';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { PendingCard, ReviewCard } from '@/web/components/client-reviews/ReviewCards';
import type { MyReview, Pending, Stats } from '@/web/components/client-reviews/types';

const NO_STATS: Stats = { left: 0, pending: 0, avg_given: null };

/** Two to a row on a phone, and a third alone takes the row. */
function ReviewStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <motion.div
            variants={listItem}
            className="grid grid-cols-2 gap-3 sm:grid-cols-3 [&>:last-child:nth-child(odd)]:col-span-2 sm:[&>:last-child:nth-child(odd)]:col-span-1"
        >
            <KpiStatCard label="Reviews written" value={stats.left} icon={MessageSquare} accentColor="indigo" />
            <KpiStatCard label="Waiting for your review" value={stats.pending} icon={PenLine} accentColor="amber" />
            {stats.avg_given ? (
                <KpiStatCard
                    label="Average you gave"
                    value={stats.avg_given.toFixed(1)}
                    icon={TrendingUp}
                    accentColor="emerald"
                />
            ) : null}
        </motion.div>
    );
}

function NeedsReview({ pending }: { pending: Pending[] }): ReactElement {
    const [openFor, setOpenFor] = useState<number | null>(null);
    return (
        <motion.div variants={listItem} className="space-y-3">
            <h2 className="text-sm font-semibold tracking-wider text-muted-foreground uppercase">Needs your review</h2>
            <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3">
                {pending.map((p) => (
                    <motion.div key={p.appointment_id} variants={listItem}>
                        <PendingCard
                            p={p}
                            open={openFor === p.appointment_id}
                            onOpen={() => {
                                setOpenFor(p.appointment_id);
                            }}
                            onClose={() => {
                                setOpenFor(null);
                            }}
                        />
                    </motion.div>
                ))}
            </motion.div>
        </motion.div>
    );
}

function LeftReviews({ mine }: { mine: MyReview[] }): ReactElement {
    return (
        <motion.div variants={listItem} className="space-y-3">
            <h2 className="text-sm font-semibold tracking-wider text-muted-foreground uppercase">
                Reviews you've left
            </h2>
            {mine.length === 0 ? (
                <EmptyState
                    icon={<Star className="h-6 w-6" />}
                    title="No reviews yet"
                    description="When an appointment is done, you can rate your pro here."
                    className="max-w-none"
                />
            ) : (
                <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3">
                    {mine.map((r) => (
                        <motion.div key={r.id} variants={listItem}>
                            <ReviewCard r={r} />
                        </motion.div>
                    ))}
                </motion.div>
            )}
        </motion.div>
    );
}

export default function ClientReviews({ user, profileContext }: PortalPageProps): ReactElement {
    const mine = usePageProps<MyReview[]>('mine', []);
    const pending = usePageProps<Pending[]>('pending', []);
    const stats = usePageProps<Stats>('stats', NO_STATS);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-reviews"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="REPUTATION"
            title="Your reviews"
            subtitle="Your reviews help neighbors find good pros."
        >
            <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3">
                {stats.left + stats.pending > 0 ? <ReviewStats stats={stats} /> : null}
                {pending.length > 0 ? <NeedsReview pending={pending} /> : null}
                <LeftReviews mine={mine} />
            </motion.div>
        </PageShell>
    );
}
