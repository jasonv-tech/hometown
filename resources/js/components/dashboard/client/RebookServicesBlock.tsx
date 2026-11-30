import type { ReactElement } from 'react';
import React from 'react';
import { BentoTile, EmptyHint } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconArrowUpRight, IconBuildingStore, IconChevronRight, IconStar } from '@/components/icons';
import type { AppointmentLite } from '../types';

interface Props {
    recentCompleted: AppointmentLite[];
}

/**
 * RebookServicesBlock, derived from the user's completed jobs so they can "do it again" with one click. Empty state
 * nudges to AI chat.
 */
export function RebookServicesBlock({ recentCompleted }: Props): ReactElement {
    const categories = React.useMemo(() => {
        const seen = new Map<string, { title: string }>();
        for (const a of recentCompleted) {
            const t = a.title ?? a.listing?.title;
            if (t && !seen.has(t)) seen.set(t, { title: t });
        }
        return Array.from(seen.values()).slice(0, 6);
    }, [recentCompleted]);
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 6 }}>
            <Header />
            {categories.length === 0 ? (
                <EmptyHint
                    icon={<IconStar size={20} stroke={1.75} />}
                    text="Services you’ve had done show up here, to book again in one step."
                />
            ) : (
                <Grid categories={categories} />
            )}
        </BentoTile>
    );
}

function Header() {
    return (
        <div className="flex items-start justify-between gap-2">
            <div className="flex items-start gap-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                    <IconBuildingStore size={16} stroke={1.75} />
                </span>
                <div>
                    <p className="font-display text-base font-semibold tracking-tight text-foreground">
                        Want it again?
                    </p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        Pick a service you&apos;ve booked before, and we&apos;ll skip the questions.
                    </p>
                </div>
            </div>
            <Button asChild size="sm" variant="ghost" className="h-7 shrink-0 gap-1 text-xs">
                <a href="/portal/client/appointments">
                    Past visits <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function Grid({ categories }: { categories: { title: string }[] }) {
    return (
        // Half the page wide from lg, the tile keeps one service a row, so a name like "Garbage disposal repair" is read whole.
        <div className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-1">
            {categories.map((c) => (
                <a
                    key={c.title}
                    href={`/portal/chat?new=1&service=${encodeURIComponent(c.title)}`}
                    className="group flex items-center justify-between gap-2 rounded-xl border border-border/60 bg-portal-accent-soft/20 p-3 transition-colors hover:border-foreground/25 hover:bg-portal-accent-soft/50"
                >
                    <p className="min-w-0 truncate text-sm font-medium text-foreground" title={c.title}>
                        {c.title}
                    </p>
                    <span className="inline-flex shrink-0 items-center gap-1 text-xs font-medium whitespace-nowrap text-foreground group-hover:underline">
                        Book again <IconArrowUpRight size={11} stroke={2} />
                    </span>
                </a>
            ))}
        </div>
    );
}
