import type { ReactElement } from 'react';
import React from 'react';
import { Crown, Flame, Gem, Medal, Shield, Star, Sword, Trophy } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { ProgressRing } from '@/components/ui/ProgressRing';
import { cn } from '@/lib/utils';

export interface RankSummary {
    tier?: string;
    total_xp?: number;
    next_tier?: string | null;
    min_xp_for_next?: number | null;
    perks?: string[];
    next_perks?: string[];
    level?: number;
}

interface RankCardProps {
    rank: RankSummary;
    compact?: boolean;
    className?: string;
}

const tierIconMap: Record<string, React.ComponentType<{ className?: string | undefined }>> = {
    initiate: Star,
    apprentice: Shield,
    journeyman: Sword,
    expert: Medal,
    master: Trophy,
    grandmaster: Crown,
    legendary: Flame,
    mythic: Gem,
    ascended: Star,
    sovereign: Crown,
};

/** Each rank's badge colors, and the dot beside its perks: literal classes, so Tailwind generates them. */
const TIER_STYLE: Record<string, { color: string; dot: string }> = {
    initiate: { color: 'text-muted-foreground bg-muted-foreground/10', dot: 'bg-muted-foreground' },
    apprentice: { color: 'text-info-ink bg-info/10', dot: 'bg-info-ink' },
    journeyman: { color: 'text-success-ink bg-success/10', dot: 'bg-success-ink' },
    expert: { color: 'text-success-ink bg-success/10', dot: 'bg-success-ink' },
    master: { color: 'text-warning-ink bg-muted', dot: 'bg-warning-ink' },
    grandmaster: { color: 'text-foreground bg-primary', dot: 'bg-foreground' },
    legendary: { color: 'text-danger-ink bg-destructive/10', dot: 'bg-danger-ink' },
    mythic: { color: 'text-fuchsia-500 bg-fuchsia-500/10', dot: 'bg-fuchsia-500' },
    ascended: { color: 'text-foreground bg-muted', dot: 'bg-foreground' },
    sovereign: { color: 'text-foreground bg-muted', dot: 'bg-foreground' },
};
const INITIATE_STYLE = { color: 'text-muted-foreground bg-muted-foreground/10', dot: 'bg-muted-foreground' };

export const rankLabel = (slug?: string | null): string =>
    slug ? slug.charAt(0).toUpperCase() + slug.slice(1) : 'Initiate';
const label = rankLabel;

/** Where a pro stands in their rank, read one way wherever a rank shows: the home page and the daily brief. */
export function rankProgress(rank: RankSummary): { total: number; pct: number; xpToNext: number; next: string | null } {
    const total = rank.total_xp ?? 0;
    const nextMin = rank.min_xp_for_next;
    const pct = nextMin
        ? Math.min(100, Math.round(((total % Math.max(1, nextMin)) * 100) / Math.max(1, nextMin)))
        : 100;

    return {
        total,
        pct,
        xpToNext: nextMin ? Math.max(0, nextMin - total) : 0,
        next: rank.next_tier && nextMin ? rankLabel(rank.next_tier) : null,
    };
}

const styleOf = (tier: string): { color: string; dot: string } => TIER_STYLE[tier] ?? INITIATE_STYLE;

/** Compact shows two of the current perks and none of the next rank's. */
function perksOf(rank: RankSummary, compact: boolean): { perks: string[]; nextPerks: string[] } {
    const perks = rank.perks ?? [];
    return compact ? { perks: perks.slice(0, 2), nextPerks: [] } : { perks, nextPerks: rank.next_perks ?? [] };
}

function RankHeading({ rank, tier, compact }: { rank: RankSummary; tier: string; compact: boolean }): ReactElement {
    const Icon = tierIconMap[tier] ?? Star;
    const style = styleOf(tier);
    return (
        <div
            className={cn(
                'flex flex-row items-center gap-4',
                compact ? 'sm:flex-row sm:items-center sm:gap-4' : 'sm:flex-col sm:items-start sm:gap-3',
            )}
        >
            <div className={cn('flex h-14 w-14 items-center justify-center rounded-2xl', style.color)}>
                <Icon className="h-7 w-7" />
            </div>
            <div>
                <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">Rank</p>
                <p className="text-xl font-semibold text-foreground">{label(tier)}</p>
                {rank.level != null ? <p className="text-xs text-muted-foreground">Level {rank.level}</p> : null}
            </div>
        </div>
    );
}

function RankProgress({ rank, compact }: { rank: RankSummary; compact: boolean }): ReactElement {
    const { total, pct, xpToNext } = rankProgress(rank);
    const nextMin = rank.min_xp_for_next;
    return (
        <div className="flex items-center gap-4">
            <ProgressRing
                value={pct}
                size={compact ? 72 : 88}
                strokeWidth={compact ? 7 : 8}
                indicatorClassName="text-foreground"
            >
                <div className="text-center">
                    <p className={cn('font-semibold', compact ? 'text-sm' : 'text-base')}>{pct}%</p>
                    <p className="text-[9px] tracking-wide text-muted-foreground uppercase">to next</p>
                </div>
            </ProgressRing>
            <div className="min-w-0">
                <p className="text-sm text-muted-foreground">{total.toLocaleString()} XP total</p>
                {rank.next_tier && nextMin ? (
                    <p className="mt-1 text-xs text-muted-foreground">
                        {xpToNext.toLocaleString()} XP to{' '}
                        <span className="font-medium text-foreground">{label(rank.next_tier)}</span>
                    </p>
                ) : (
                    <p className="mt-1 text-xs text-muted-foreground">Top rank reached</p>
                )}
            </div>
        </div>
    );
}

function CurrentPerks({ perks, dot }: { perks: string[]; dot: string }): ReactElement {
    return (
        <div className="mt-4">
            <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">Current perks</p>
            <ul className="mt-2 space-y-1">
                {perks.map((p) => (
                    <li key={p} className="flex items-start gap-2 text-sm text-foreground">
                        <span className={cn('mt-1 h-1.5 w-1.5 shrink-0 rounded-full', dot)} />
                        <span>{p}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function NextPerks({ perks, nextTier }: { perks: string[]; nextTier: string }): ReactElement {
    return (
        <div className="mt-4 rounded-xl border border-dashed border-border bg-muted/30 p-3">
            <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                Next at {label(nextTier)}
            </p>
            <ul className="mt-2 space-y-1">
                {perks.map((p) => (
                    <li key={p} className="flex items-start gap-2 text-sm text-muted-foreground">
                        <span className="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-muted-foreground/40" />
                        <span>{p}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

export function RankCard({ rank, compact = false, className }: RankCardProps): ReactElement {
    const tier = (rank.tier ?? 'initiate').toLowerCase();
    const { perks, nextPerks } = perksOf(rank, compact);

    return (
        <Card className={cn('overflow-hidden', className)}>
            {/* Compact sits in a narrow column: the rank over its progress, so "450 XP to Apprentice" never breaks in two. */}
            <CardContent className={cn('flex flex-col gap-5 p-5 sm:p-6', !compact && 'sm:flex-row sm:items-start')}>
                <RankHeading rank={rank} tier={tier} compact={compact} />
                <div className="flex-1">
                    <RankProgress rank={rank} compact={compact} />
                    {perks.length > 0 ? <CurrentPerks perks={perks} dot={styleOf(tier).dot} /> : null}
                    {nextPerks.length > 0 ? <NextPerks perks={nextPerks} nextTier={rank.next_tier ?? ''} /> : null}
                </div>
            </CardContent>
        </Card>
    );
}
