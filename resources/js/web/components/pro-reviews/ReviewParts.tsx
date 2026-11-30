import { useMemo, type ReactElement } from 'react';
import { Star, MessageCircle, TrendingUp, Award } from 'lucide-react';
import { motion } from 'framer-motion';
import type { EChartsOption } from 'echarts';
import { fadeIn, listItem } from '@/lib/motion';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { cn } from '@/lib/utils';
import { formatAppointmentTime } from '@/lib/formatters';
import { useChartColors } from '@/lib/useChartColors';
import { businessToday, daysBetween, ratingChartOption } from '@/lib/ratingChart';

export interface Aggregate {
    count: number;
    avg: number | null;
    distribution: Record<1 | 2 | 3 | 4 | 5, number>;
}
export interface ReviewItem {
    id: number;
    stars: number;
    title?: string | null;
    comment?: string | null;
    created_at?: string;
    client?: { first_name?: string; last_name?: string; profile_picture?: string | null } | null;
}
export interface TrendPoint {
    date: string;
    avg: number;
    count: number;
}

const SCORES = [5, 4, 3, 2, 1] as const;
const STAR_KEYS = [1, 2, 3, 4, 5] as const;

const starBarColors: Record<number, string> = {
    5: 'bg-success',
    4: 'bg-info',
    3: 'bg-warning',
    2: 'bg-accent-warm',
    1: 'bg-destructive',
};

function Stars({ value, size = 14 }: { value: number; size?: number }): ReactElement {
    return (
        <div className="flex items-center gap-0.5">
            {STAR_KEYS.map((i) => (
                <Star
                    key={i}
                    size={size}
                    className={cn(i <= Math.round(value) ? 'fill-primary text-primary' : 'text-muted')}
                />
            ))}
        </div>
    );
}

const initials = (c: ReviewItem['client']): string =>
    `${c?.first_name?.[0] ?? ''}${c?.last_name?.[0] ?? ''}`.toUpperCase() || '?';

const nameOf = (c: ReviewItem['client']): string =>
    c ? `${c.first_name ?? ''} ${c.last_name ?? ''}`.trim() : 'Anonymous';

/** The last 90 days, each in its place, drawn as Reports draws ratings (ratingChartOption). */
export function useTrendOption(trend: TrendPoint[]): EChartsOption {
    const colors = useChartColors();
    return useMemo(() => {
        const today = businessToday();
        const start = new Date(`${today}T00:00:00Z`);
        start.setUTCDate(start.getUTCDate() - 89);
        const tooltip = {
            backgroundColor: colors.card,
            borderColor: colors.border,
            textStyle: { color: colors.foreground },
        };
        return ratingChartOption(daysBetween(start.toISOString().slice(0, 10), today), trend, colors, tooltip);
    }, [trend, colors]);
}

export function ReviewKpis({ aggregate, newReviews }: { aggregate: Aggregate; newReviews: number }): ReactElement {
    const fiveStarPct = aggregate.count > 0 ? Math.round((aggregate.distribution[5] * 100) / aggregate.count) : 0;
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <div className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                <KpiStatCard
                    label="Overall rating"
                    value={aggregate.avg ? aggregate.avg.toFixed(1) : '—'}
                    icon={Star}
                    accentColor="amber"
                    sub="out of 5.0"
                />
                <KpiStatCard label="Total reviews" value={aggregate.count} icon={MessageCircle} accentColor="indigo" />
                <KpiStatCard label="5-star rate" value={`${String(fiveStarPct)}%`} icon={Award} accentColor="emerald" />
                <KpiStatCard
                    label="Last 90 days"
                    value={newReviews}
                    icon={TrendingUp}
                    accentColor="sky"
                    sub={newReviews === 1 ? 'new review' : 'new reviews'}
                />
            </div>
        </motion.div>
    );
}

export function ScoreDistribution({ aggregate }: { aggregate: Aggregate }): ReactElement {
    const distTotal = SCORES.reduce((sum, s) => sum + aggregate.distribution[s], 0) || 1;
    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <Card className="mb-6 shadow-sm">
                <CardHeader>
                    <CardTitle className="text-base font-semibold">Score distribution</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {SCORES.map((s) => {
                        const count = aggregate.distribution[s];
                        const pct = Math.round((count * 100) / distTotal);
                        return (
                            <div key={s} className="flex items-center gap-3">
                                <span className="w-8 text-sm font-medium text-foreground">
                                    {s} <Star className="inline h-3 w-3 fill-primary text-primary" />
                                </span>
                                <div className="h-3 flex-1 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className={cn('h-full rounded-full transition-all', starBarColors[s])}
                                        style={{ width: `${String(pct)}%` }}
                                    />
                                </div>
                                <span className="w-12 text-right text-sm font-medium text-muted-foreground">
                                    {count}
                                </span>
                            </div>
                        );
                    })}
                </CardContent>
            </Card>
        </motion.div>
    );
}

export function ReviewRow({ r }: { r: ReviewItem }): ReactElement {
    return (
        <motion.li variants={listItem} className="px-6 py-4 transition-colors hover:bg-muted/50">
            <div className="flex gap-4">
                <Avatar className="h-10 w-10 shrink-0">
                    <AvatarFallback className="text-xs">{initials(r.client)}</AvatarFallback>
                </Avatar>
                <div className="min-w-0 flex-1">
                    <div className="flex items-center justify-between gap-2">
                        <p className="truncate text-sm font-medium text-foreground">{nameOf(r.client)}</p>
                        <Stars value={r.stars} />
                    </div>
                    {r.title ? <p className="mt-1 text-sm font-semibold text-foreground">{r.title}</p> : null}
                    {r.comment ? <p className="mt-1 text-sm text-muted-foreground">{r.comment}</p> : null}
                    {r.created_at ? (
                        <p className="mt-1 text-xs text-muted-foreground">
                            {formatAppointmentTime(r.created_at, {
                                month: 'short',
                                day: 'numeric',
                                year: 'numeric',
                            })}
                        </p>
                    ) : null}
                </div>
            </div>
        </motion.li>
    );
}
