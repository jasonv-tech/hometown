import type { ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import {
    IconBolt,
    IconChevronRight,
    IconCircleCheck,
    IconClipboardList,
    IconFileText,
    IconStar,
    IconTrophy,
    IconUser,
    IconUserPlus,
} from '@/components/icons';
import { cn } from '@/lib/utils';
import { rankLabel, rankProgress, type RankSummary } from '@/components/shared/RankCard';
import type { QuickStartItem } from './types';

interface Props {
    items: QuickStartItem[];
    /** The pro's rank, as the daily brief's rank card reads it. */
    rank: RankSummary;
    /** Where the "View all" link points. */
    questsHref?: string;
}

const LG_COLUMNS: Record<number, string> = {
    1: 'lg:grid-cols-1',
    2: 'lg:grid-cols-2',
    3: 'lg:grid-cols-3',
    4: 'lg:grid-cols-4',
};

/**
 * QuickStartRow, bottom row of the dashboard with XP-incentivized onboarding tasks + a Level / progress card. Drives
 * day-1 momentum.
 */
export function QuickStartRow({ items, rank, questsHref = '/portal/contractor/quests' }: Props): ReactElement {
    const completed = items.filter((i) => i.done).length;
    const total = items.length;
    // Up to 4 PENDING items, so the row never goes stale once a step is done. When all are done the LevelBar still
    // renders, full width.
    const pending = items.filter((i) => !i.done).slice(0, 4);
    return (
        <BentoTile id="quick-start" col={{ base: 12 }} className="scroll-mt-20 !p-4">
            <Header completed={completed} total={total} questsHref={questsHref} />
            <div
                className={
                    'mt-3 grid w-full gap-3 ' +
                    (pending.length === 0
                        ? 'grid-cols-1'
                        : 'grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(220px,260px)] lg:items-stretch')
                }
            >
                {pending.length > 0 && (
                    // Stretches to fill all available horizontal space; cards adapt 1-up on mobile, 2-up on sm, 4-up on
                    // lg, scales on xl. Each card gets `min-w-0` so long labels truncate inside the card. As many
                    // columns as steps left, so three steps fill the row instead of leaving a gap.
                    <div className={cn('grid grid-cols-1 gap-2 sm:grid-cols-2', LG_COLUMNS[pending.length])}>
                        {pending.map((item) => (
                            <QuickStartCard key={item.key} item={item} />
                        ))}
                    </div>
                )}
                <RankBar rank={rank} />
            </div>
        </BentoTile>
    );
}

function Header({ completed, total, questsHref }: { completed: number; total: number; questsHref: string }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="flex items-center gap-2">
                <IconBolt size={14} stroke={1.75} className="text-foreground" />
                <p className="text-[12px] font-semibold tracking-tight text-foreground">Setup</p>
                <span className="num-tabular text-[11px] text-muted-foreground">
                    {completed}/{total} completed
                </span>
            </div>
            <Button asChild size="sm" variant="ghost" className="h-7 gap-1 text-xs">
                <a href={questsHref}>
                    View all quests <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function QuickStartCard({ item }: { item: QuickStartItem }) {
    const itemPct = item.done ? 100 : 0;
    // .badge-soft sets its own display outside the utility layer: a wrapper shows or hides it.
    const xp =
        item.xp != null ? (
            <span className="badge-soft" data-tone={item.done ? 'success' : 'accent'}>
                +{item.xp} XP
            </span>
        ) : null;
    return (
        <a
            href={item.href}
            title={item.label}
            className={cn(
                // A row on a phone, where three cards of one line each took half the screen; a card from sm.
                'group flex min-w-0 items-center gap-3 rounded-lg border bg-card/40 p-3 transition-colors sm:block',
                item.done
                    ? 'border-success/40 bg-success/5'
                    : 'border-border hover:border-foreground/25 hover:bg-portal-accent-soft/30',
            )}
        >
            <div className="flex shrink-0 items-center justify-between gap-2">
                <span className="flex h-7 w-7 items-center justify-center rounded-md bg-portal-accent-soft text-foreground">
                    <QuickStartIcon name={item.icon} done={item.done} />
                </span>
                {xp && <span className="hidden sm:inline-flex">{xp}</span>}
            </div>
            {/* Two lines kept from sm: a label that wraps would push its bar below the others. */}
            <p className="min-w-0 flex-1 truncate text-sm font-medium text-foreground sm:mt-2 sm:line-clamp-2 sm:min-h-[2lh] sm:whitespace-normal">
                {item.label}
            </p>
            {xp && <span className="shrink-0 sm:hidden">{xp}</span>}
            <IconChevronRight
                size={16}
                stroke={1.75}
                className="shrink-0 text-muted-foreground sm:hidden"
                aria-hidden
            />
            <div className="mt-2 hidden h-1 w-full overflow-hidden rounded-full bg-muted sm:block">
                <div
                    className="h-full rounded-full bg-portal-accent transition-[width] duration-700"
                    style={{ width: `${String(itemPct)}%` }}
                />
            </div>
            <p className="num-tabular mt-1 hidden text-[11px] text-muted-foreground sm:block">
                {item.done ? 'Complete' : 'To do'}
            </p>
        </a>
    );
}

const QUICK_START_ICONS: Record<string, ReactElement> = {
    user: <IconUser size={14} stroke={1.75} />,
    file: <IconFileText size={14} stroke={1.75} />,
    star: <IconStar size={14} stroke={1.75} />,
    'user-plus': <IconUserPlus size={14} stroke={1.75} />,
};

function QuickStartIcon({ name, done }: { name?: string | undefined; done: boolean }): ReactElement {
    if (done) return <IconCircleCheck size={16} stroke={2} />;
    return QUICK_START_ICONS[name ?? ''] ?? <IconClipboardList size={14} stroke={1.75} />;
}

/** The rank the daily brief shows: its name, how far to the next one, and the XP left. */
function RankBar({ rank }: { rank: RankSummary }) {
    const { pct, xpToNext, next } = rankProgress(rank);
    return (
        <div className="flex items-center gap-3 rounded-lg border border-border/60 bg-card/40 p-3 lg:min-w-[180px]">
            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-portal-accent-soft text-foreground">
                <IconTrophy size={20} stroke={1.75} />
            </div>
            <div className="min-w-0 flex-1">
                <p className="font-display text-sm font-semibold text-foreground">{rankLabel(rank.tier)}</p>
                {rank.level != null && <p className="text-[11px] text-muted-foreground">Level {rank.level}</p>}
                <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted">
                    <div
                        className="h-full rounded-full bg-portal-accent transition-[width] duration-700"
                        style={{ width: `${String(pct)}%` }}
                    />
                </div>
                <p className="num-tabular mt-1 text-[11px] text-muted-foreground">
                    {next ? (
                        <>
                            <span className="font-semibold text-foreground">{xpToNext.toLocaleString('en-US')} XP</span>{' '}
                            to {next}
                        </>
                    ) : (
                        'Top rank reached'
                    )}
                </p>
            </div>
        </div>
    );
}
