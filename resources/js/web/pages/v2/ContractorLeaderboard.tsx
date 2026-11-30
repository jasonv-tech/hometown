import type { ReactElement } from 'react';
import React from 'react';
import { Crown, Flame, Medal, Shield, Star, Sword, Trophy } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { usePageProps } from '@/hooks/usePageProps';
import { cn } from '@/lib/utils';
import type { User, ProfileContext } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';
import { Button } from '@/components/ui/button';

interface Row {
    rank: number;
    user_id: number;
    name: string;
    initials: string;
    tier: string;
    total_xp: number;
}

interface Me {
    all_time: { rank: number | null; total_xp: number; tier: string };
    this_month: { total_xp: number; tier: string };
}

interface Props {
    user: User | null;
    profileContext: ProfileContext | null;
}

const tierIcon: Record<string, React.ComponentType<{ className?: string | undefined }>> = {
    initiate: Star,
    apprentice: Shield,
    journeyman: Sword,
    expert: Medal,
    master: Trophy,
    grandmaster: Crown,
    legendary: Flame,
    mythic: Crown,
    ascended: Crown,
    sovereign: Crown,
};

const tierBg: Record<string, string> = {
    initiate: 'bg-slate-500/10 text-slate-500',
    apprentice: 'bg-sky-500/10 text-sky-500',
    journeyman: 'bg-emerald-500/10 text-emerald-500',
    expert: 'bg-teal-500/10 text-teal-500',
    master: 'bg-muted text-amber-500',
    grandmaster: 'bg-muted text-orange-500',
    legendary: 'bg-rose-500/10 text-rose-500',
    mythic: 'bg-fuchsia-500/10 text-fuchsia-500',
    ascended: 'bg-portal-accent-soft text-foreground',
    sovereign: 'bg-portal-accent-soft text-foreground',
};

const label = (slug: string) => slug.charAt(0).toUpperCase() + slug.slice(1);

function Podium({ rank }: { rank: number }) {
    const podium: Record<number, string> = {
        1: 'bg-primary text-primary-foreground',
        2: 'bg-slate-300 text-slate-900 ring-2 ring-slate-200 dark:bg-slate-500 dark:text-slate-50 dark:ring-slate-400',
        3: 'bg-[#C2410C] text-white',
    };
    if (podium[rank]) {
        return (
            <span
                className={cn(
                    'inline-flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold',
                    podium[rank],
                )}
            >
                {rank}
            </span>
        );
    }
    return <span className="text-sm font-semibold text-muted-foreground">#{rank}</span>;
}

function Table({ rows, me, isMonth, meId }: { rows: Row[]; me: Me; isMonth: boolean; meId: number | null }) {
    if (rows.length === 0) {
        return (
            <EmptyState
                icon={<Trophy className="h-6 w-6" />}
                title="Nobody on the board yet"
                description="XP comes from finished jobs, reviews and referrals. Your first finished job puts you on it."
                action={
                    <Button asChild variant="outline">
                        <a href="/portal/contractor/quests">See how to earn XP</a>
                    </Button>
                }
            />
        );
    }
    // This month's place is the one in this month's rows: the card said ", " under the pro's own #1.
    const youRank = isMonth ? (rows.find((r) => r.user_id === meId)?.rank ?? null) : me.all_time.rank;
    const youXp = isMonth ? me.this_month.total_xp : me.all_time.total_xp;
    const youTier = isMonth ? me.this_month.tier : me.all_time.tier;

    return (
        <Card>
            <CardContent className="p-0">
                <ul className="divide-y divide-border">
                    {rows.map((r) => {
                        const Icon = tierIcon[r.tier] ?? Star;
                        const tone = tierBg[r.tier] ?? tierBg['initiate'];
                        return (
                            <li key={r.user_id} className="flex items-center gap-4 px-4 py-3 sm:px-6">
                                <div className="w-8 shrink-0 text-center">
                                    <Podium rank={r.rank} />
                                </div>
                                <Avatar className="h-9 w-9 shrink-0">
                                    <AvatarFallback className="text-xs">{r.initials}</AvatarFallback>
                                </Avatar>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-medium text-foreground">{r.name}</p>
                                    <p className="text-xs text-muted-foreground">{label(r.tier)}</p>
                                </div>
                                <div className={cn('flex h-8 w-8 items-center justify-center rounded-lg', tone)}>
                                    <Icon className="h-4 w-4" />
                                </div>
                                <p className="w-20 shrink-0 text-right text-sm font-semibold text-foreground">
                                    {r.total_xp.toLocaleString()} XP
                                </p>
                            </li>
                        );
                    })}
                </ul>
            </CardContent>
            {(youRank !== null || youXp > 0) && (
                <div className="sticky bottom-0 border-t-2 border-foreground/25 bg-muted px-4 py-3 sm:px-6">
                    <div className="flex items-center gap-4">
                        <div className="w-8 shrink-0 text-center text-xs font-semibold text-foreground">
                            {youRank ? `#${String(youRank)}` : ''}
                        </div>
                        <p className="min-w-0 flex-1 text-sm font-medium text-foreground">Your standing</p>
                        <p className="text-xs text-muted-foreground">{label(youTier)}</p>
                        <p className="w-20 shrink-0 text-right text-sm font-semibold text-foreground">
                            {youXp.toLocaleString()} XP
                        </p>
                    </div>
                </div>
            )}
        </Card>
    );
}

export default function ContractorLeaderboardV2({ user, profileContext }: Props): ReactElement {
    const allTime = usePageProps<Row[]>('all-time', []);
    const thisMonth = usePageProps<Row[]>('this-month', []);
    const me = usePageProps<Me>('me', {
        all_time: { rank: null, total_xp: 0, tier: 'initiate' },
        this_month: { total_xp: 0, tier: 'initiate' },
    });
    const window = usePageProps<{ month_label: string }>('window', { month_label: '' });

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-leaderboard"
            eyebrow="GROWTH"
            title="Leaderboard"
            subtitle="Top pros on Hometown Workforce by XP earned."
        >
            <Tabs defaultValue="month">
                <TabsList>
                    <TabsTrigger value="month">{window.month_label || 'This month'}</TabsTrigger>
                    <TabsTrigger value="all">All-time</TabsTrigger>
                </TabsList>
                <TabsContent value="month" className="mt-6">
                    <Table rows={thisMonth} me={me} isMonth meId={user?.id ?? null} />
                </TabsContent>
                <TabsContent value="all" className="mt-6">
                    <Table rows={allTime} me={me} isMonth={false} meId={user?.id ?? null} />
                </TabsContent>
            </Tabs>
        </PageShell>
    );
}
