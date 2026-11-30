import { useMemo, useState, type ReactElement } from 'react';
import { Award, ListChecks, Star, Trophy } from 'lucide-react';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { Badge } from '@/components/ui/badge';
import { RankCard, type RankSummary } from '@/components/shared/RankCard';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import EmptyState from '@/components/ui/EmptyState';

// Legacy quest + badge copy is stored in the DB with leading emoji icons.
// Keep the records intact for mobile parity but strip the glyphs for the
// web UI so 2026 visual standards apply uniformly (Lucide + typography only).
const EMOJI_PREFIX_RE =
    /^\s*(?:\p{Extended_Pictographic}|\p{Emoji_Presentation}|[\u2600-\u27BF])[\uFE00-\uFE0F\u200D]?\s*/u;
const clean = (s?: string | null): string => (s ? s.replace(EMOJI_PREFIX_RE, '').trimStart() : '');

interface Quest {
    id: number | string;
    code?: string;
    title?: string;
    description?: string;
    xp_value?: number;
    difficulty?: string;
    /** locked, in_progress or completed. */
    status: string;
    progress?: number;
    completed_at?: string | null;
    // legacy shape from v1 code paths, preferred when present
    quest_definition?: {
        title?: string;
        description?: string;
        xp_value?: number;
        category?: string;
        difficulty?: string;
    } | null;
}

interface BadgeItem {
    id: number | string;
    name?: string;
    description?: string;
    icon?: string;
    awarded_at?: string | null;
}

interface Stats {
    total_quests?: number;
    completed_quests?: number;
    in_progress_quests?: number;
    total_badges?: number;
}

const difficultyTone: Record<string, string> = {
    easy: 'bg-success/10 text-success-ink',
    medium: 'bg-muted text-warning-ink',
    hard: 'bg-destructive/10 text-danger-ink',
    legendary: 'bg-portal-accent-soft text-foreground dark:text-foreground',
};

type Tab = 'all' | 'in_progress' | 'completed' | 'locked';

/** The quest as the page shows it: the definition's words when the record carries one (the older shape). */
function shownQuest(quest: Quest): { title: string; description: string; difficulty: string | undefined; xp: number } {
    const def = quest.quest_definition ?? {};
    return {
        title: clean(def.title ?? quest.title) || 'Quest',
        description: clean(def.description ?? quest.description),
        difficulty: def.difficulty ?? quest.difficulty,
        xp: def.xp_value ?? quest.xp_value ?? 0,
    };
}

function progressOf(quest: Quest): number {
    return Math.min(100, quest.progress ?? (quest.status === 'completed' ? 100 : 0));
}

function QuestCard({ quest }: { quest: Quest }): ReactElement {
    const shown = shownQuest(quest);
    return (
        <Card className={quest.status === 'locked' ? 'opacity-60' : ''}>
            <CardHeader className="space-y-2">
                <div className="flex items-start justify-between gap-2">
                    <CardTitle className="text-sm font-semibold">{shown.title}</CardTitle>
                    {shown.difficulty ? (
                        <span
                            className={`inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                difficultyTone[shown.difficulty] ?? 'bg-muted text-muted-foreground'
                            }`}
                        >
                            {shown.difficulty}
                        </span>
                    ) : null}
                </div>
                {shown.description ? <CardDescription className="text-xs">{shown.description}</CardDescription> : null}
            </CardHeader>
            <CardContent className="space-y-3">
                {quest.status === 'locked' ? null : (
                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary transition-all"
                            style={{ width: `${String(progressOf(quest))}%` }}
                        />
                    </div>
                )}
                <div className="flex items-center justify-between text-xs">
                    <Badge variant="outline">{quest.status.replace('_', ' ')}</Badge>
                    <span className="font-semibold text-foreground">+{shown.xp} XP</span>
                </div>
            </CardContent>
        </Card>
    );
}

function QuestStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-3">
            <KpiStatCard label="Completed" value={stats.completed_quests ?? 0} icon={Trophy} accentColor="emerald" />
            <KpiStatCard label="In progress" value={stats.in_progress_quests ?? 0} icon={Star} accentColor="indigo" />
            <KpiStatCard label="All quests" value={stats.total_quests ?? 0} icon={ListChecks} accentColor="slate" />
            <KpiStatCard label="Badges" value={stats.total_badges ?? 0} icon={Award} accentColor="amber" />
        </div>
    );
}

function QuestTabs({ quests }: { quests: Quest[] }): ReactElement {
    const [tab, setTab] = useState<Tab>('all');
    const filtered = useMemo(() => (tab === 'all' ? quests : quests.filter((q) => q.status === tab)), [quests, tab]);
    return (
        <Tabs
            value={tab}
            onValueChange={(v) => {
                setTab(v as Tab);
            }}
        >
            <TabsList>
                <TabsTrigger value="all">All</TabsTrigger>
                <TabsTrigger value="in_progress">In progress</TabsTrigger>
                <TabsTrigger value="completed">Completed</TabsTrigger>
                <TabsTrigger value="locked">Locked</TabsTrigger>
            </TabsList>
            <TabsContent value={tab} className="mt-6">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {filtered.length === 0 ? (
                        <EmptyState
                            className="col-span-full"
                            icon={<Trophy className="h-6 w-6" />}
                            title={tab === 'all' ? 'No quests yet' : 'No quests in this group'}
                            description={
                                tab === 'all'
                                    ? 'Quests show up here as you use Hometown Workforce.'
                                    : 'The rest of your quests are under the other tabs.'
                            }
                        />
                    ) : (
                        filtered.map((quest) => <QuestCard key={quest.id} quest={quest} />)
                    )}
                </div>
            </TabsContent>
        </Tabs>
    );
}

function Badges({ badges }: { badges: BadgeItem[] }): ReactElement {
    return (
        <Card className="mt-8">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Badges earned</CardTitle>
                <CardDescription>Recognition for your milestones</CardDescription>
            </CardHeader>
            <CardContent>
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                    {badges.map((badge) => (
                        <div key={badge.id} className="flex flex-col items-center text-center">
                            <div className="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                                <Award className="h-6 w-6 text-foreground" />
                            </div>
                            <p className="mt-2 text-xs font-medium text-foreground">{clean(badge.name) || 'Badge'}</p>
                        </div>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}

export default function ContractorQuestsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const quests = usePageProps<Quest[]>('quests', []);
    const badges = usePageProps<BadgeItem[]>('badges', []);
    const stats = usePageProps<Stats>('stats', {});
    const rankSummary = usePageProps<RankSummary>('rank-summary', {});

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-quests"
            eyebrow="GROWTH"
            title="Quests"
            subtitle="Finish challenges to earn XP, badges and a higher rank."
        >
            <div className="mb-6 grid grid-cols-1 gap-3 lg:grid-cols-3">
                <RankCard rank={rankSummary} className="lg:col-span-2" />
                <QuestStats stats={stats} />
            </div>
            <QuestTabs quests={quests} />
            {badges.length > 0 ? <Badges badges={badges} /> : null}
        </PageShell>
    );
}
