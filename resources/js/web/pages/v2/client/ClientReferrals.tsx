import { useEffect, useState, type ReactElement } from 'react';
import { toast } from 'sonner';
import { Share2, Copy, Check, Users, Gift } from 'lucide-react';
import { motion } from 'framer-motion';
import { listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { usePageProps } from '@/hooks/usePageProps';
import { formatDate } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { PortalPageProps } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';

interface ReferralDTO {
    id: number;
    name: string;
    joined_at: string;
    status: string;
}

const statusBorderColor: Record<string, string> = {
    active: 'border-l-success',
    pending: 'border-l-warning',
    expired: 'border-l-muted-foreground/40',
    completed: 'border-l-info',
};

function getBorderColor(status: string): string {
    return statusBorderColor[status.toLowerCase()] ?? 'border-l-primary';
}

interface ShareTerms {
    referralCode: string;
    referralLink: string;
    referredFreeDays: number;
    rewardDays: number;
    maxRewards: number;
}

/** The link to share, copied with one button; "Copied" shows for two seconds. */
function ShareCard({ referralCode, referralLink, referredFreeDays, rewardDays, maxRewards }: ShareTerms): ReactElement {
    const [copied, setCopied] = useState(false);
    useEffect(() => {
        if (!copied) return undefined;
        const timer = window.setTimeout(() => {
            setCopied(false);
        }, 2000);
        return () => {
            window.clearTimeout(timer);
        };
    }, [copied]);
    const copy = async (): Promise<void> => {
        try {
            await navigator.clipboard.writeText(referralLink);
            setCopied(true);
        } catch {
            toast.error('The browser didn’t allow copying. Select the link and copy it.');
        }
    };
    return (
        <Card className="shadow-sm">
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Share2 className="h-4 w-4" />
                    Share your referral link
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
                <p className="text-sm text-muted-foreground">
                    The pro you invite gets{' '}
                    <span className="font-medium text-foreground">{referredFreeDays} days of Workforce free</span>. You
                    get <span className="font-medium text-foreground">{rewardDays} days of Workforce</span>, the plan
                    for pros, for each pro who subscribes, for up to {maxRewards} pros. Your code is{' '}
                    <span className="font-mono font-medium text-foreground">{referralCode}</span>.
                </p>
                <div className="flex gap-2">
                    <Input
                        readOnly
                        value={referralLink}
                        className="font-mono text-xs"
                        onClick={(e) => {
                            (e.target as HTMLInputElement).select();
                        }}
                    />
                    <Button onClick={() => void copy()} variant="outline" className="shrink-0 gap-2">
                        {copied ? (
                            <>
                                <Check className="h-4 w-4 text-success-ink" />
                                Copied
                            </>
                        ) : (
                            <>
                                <Copy className="h-4 w-4" />
                                Copy
                            </>
                        )}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

function ReferralList({ referrals }: { referrals: ReferralDTO[] }): ReactElement {
    return (
        <Card className="shadow-sm">
            <CardHeader>
                <CardTitle className="text-base">Your referrals</CardTitle>
            </CardHeader>
            <CardContent>
                {referrals.length === 0 ? (
                    <EmptyState
                        icon={<Users className="h-6 w-6" />}
                        title="No referrals yet"
                        description="Share your link and your referrals will appear here."
                    />
                ) : (
                    <motion.div className="space-y-3" variants={listStagger} initial="hidden" animate="visible">
                        {referrals.map((ref) => (
                            <motion.div key={ref.id} variants={listItem}>
                                <div
                                    className={cn(
                                        'flex items-center justify-between rounded-lg border border-l-4 border-border px-6 py-4 shadow-sm transition-shadow hover:shadow-md',
                                        getBorderColor(ref.status),
                                    )}
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium text-foreground">{ref.name}</p>
                                        <p className="text-xs text-muted-foreground">
                                            Joined {formatDate(ref.joined_at)}
                                        </p>
                                    </div>
                                    <StatusBadge status={ref.status} />
                                </div>
                            </motion.div>
                        ))}
                    </motion.div>
                )}
            </CardContent>
        </Card>
    );
}

export default function ClientReferrals({ user, profileContext }: PortalPageProps): ReactElement {
    const terms: ShareTerms = {
        referralCode: usePageProps<string>('referralCode', ''),
        referralLink: usePageProps<string>('referralLink', ''),
        referredFreeDays: usePageProps<number>('referredFreeDays', 30),
        rewardDays: usePageProps<number>('rewardDays', 15),
        maxRewards: usePageProps<number>('maxRewards', 6),
    };
    const referrals = usePageProps<ReferralDTO[]>('referrals', []);
    const totalReferrals = usePageProps<number>('totalReferrals', 0);
    const subscribedReferrals = usePageProps<number>('subscribedReferrals', 0);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-referrals"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="GROWTH"
            title="Referrals"
            subtitle="Invite pros to Hometown Workforce and get free Workforce days when they subscribe."
        >
            {/* One left edge with the page's title, like every other page. */}
            <motion.div className="space-y-3" variants={listStagger} initial="hidden" animate="visible">
                <motion.div variants={listItem} className="grid grid-cols-2 gap-3">
                    <KpiStatCard label="Pros you invited" value={totalReferrals} icon={Users} accentColor="indigo" />
                    <KpiStatCard label="Subscribed" value={subscribedReferrals} icon={Gift} accentColor="emerald" />
                </motion.div>
                <motion.div variants={listItem}>
                    <ShareCard {...terms} />
                </motion.div>
                <motion.div variants={listItem}>
                    <ReferralList referrals={referrals} />
                </motion.div>
            </motion.div>
        </PageShell>
    );
}
