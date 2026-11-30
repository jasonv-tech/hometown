import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { BentoTile, EmptyHint } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconActivity, IconCalendarEvent, IconChevronRight, IconCircleCheck, IconClock } from '@/components/icons';
import { cn } from '@/lib/utils';
import { formatAppointmentTime, formatRelativeTime } from '@/lib/formatters';
import { listItem, listStagger } from '@/lib/motion';
import type { AppointmentLite } from '../types';

interface Props {
    recentCompleted: AppointmentLite[];
    upcoming: AppointmentLite[];
    /** A visit whose day passed and the pro has not closed: the first thing to see. */
    waiting?: AppointmentLite | null;
}

type Kind = 'waiting' | 'upcoming' | 'completed';

const statusLabel = (s: string) =>
    (
        ({
            scheduled: 'Scheduled',
            on_route: 'On the way',
            arrived: 'Arrived',
            in_progress: 'In progress',
            completed: 'Done',
        }) as Record<string, string>
    )[s] ?? s;

/**
 * ActivityFeedBlock, unified mini-feed of upcoming + recently completed services. Each row is a deep link into the
 * appointment detail page.
 */
export function ActivityFeedBlock({ recentCompleted, upcoming, waiting = null }: Props): ReactElement {
    interface Item {
        id: string;
        kind: Kind;
        appointment: AppointmentLite;
    }
    const items: Item[] = [
        ...(waiting ? [{ id: `wt-${String(waiting.id)}`, kind: 'waiting' as const, appointment: waiting }] : []),
        ...upcoming.slice(0, 3).map((a): Item => ({ id: `up-${String(a.id)}`, kind: 'upcoming', appointment: a })),
        ...recentCompleted
            .slice(0, 3)
            .map((a): Item => ({ id: `cm-${String(a.id)}`, kind: 'completed', appointment: a })),
    ].slice(0, 6);
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 6 }}>
            <Header />
            {items.length === 0 ? (
                <EmptyHint
                    icon={<IconActivity size={20} stroke={1.75} />}
                    text="Your upcoming and past appointments show up here once you book."
                />
            ) : (
                <Feed items={items} />
            )}
        </BentoTile>
    );
}

function Header() {
    return (
        <div className="flex items-start justify-between gap-2">
            <div className="flex items-start gap-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                    <IconActivity size={16} stroke={1.75} />
                </span>
                <div>
                    <p className="font-display text-base font-semibold tracking-tight text-foreground">
                        What&apos;s happening
                    </p>
                    <p className="mt-0.5 text-xs text-muted-foreground">Upcoming and recent services in one place.</p>
                </div>
            </div>
            <Button asChild size="sm" variant="ghost" className="h-7 shrink-0 gap-1 text-xs">
                <a href="/portal/client/activity">
                    All <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function Feed({ items }: { items: { id: string; kind: Kind; appointment: AppointmentLite }[] }) {
    return (
        <motion.ul variants={listStagger} initial="hidden" animate="visible" className="mt-2 divide-y divide-border/60">
            {items.map((it) => (
                <FeedRow key={it.id} item={it} />
            ))}
        </motion.ul>
    );
}

interface Look {
    badge: string;
    icon: ReactElement;
    word: string;
}

/** How each kind of entry looks: its badge, its icon and the word before the service. */
function lookOf(kind: Kind, appointment: AppointmentLite): Look {
    if (kind === 'completed') {
        return {
            badge: 'bg-success/15 text-success',
            icon: <IconCircleCheck size={14} stroke={2} />,
            word: 'Completed',
        };
    }
    if (kind === 'waiting') {
        return {
            badge: 'bg-muted text-warning-ink',
            icon: <IconClock size={14} stroke={1.75} />,
            word: 'Waiting for your pro',
        };
    }
    return {
        badge: 'bg-portal-accent-soft text-foreground',
        icon: <IconCalendarEvent size={14} stroke={1.75} />,
        word: statusLabel(appointment.status ?? ''),
    };
}

const serviceOf = (appointment: AppointmentLite): string =>
    appointment.title ?? appointment.listing?.title ?? 'Service';

/** Done: how long ago, from when it was marked done (a job closed late had its hour weeks back). Ahead or waiting: the day. */
function whenOf(kind: Kind, appointment: AppointmentLite): string {
    if (kind === 'completed') {
        const at = appointment.completed_at ?? appointment.scheduled_at;
        return at ? formatRelativeTime(at) : '';
    }
    return appointment.scheduled_at
        ? formatAppointmentTime(appointment.scheduled_at, { month: 'short', day: 'numeric' })
        : '';
}

function FeedRow({ item }: { item: { id: string; kind: Kind; appointment: AppointmentLite } }): ReactElement {
    const { kind, appointment } = item;
    const look = lookOf(kind, appointment);
    return (
        <motion.li variants={listItem}>
            <a
                href={`/portal/client/appointments/${String(appointment.id)}`}
                className="flex items-center gap-3 px-2 py-2 transition-colors hover:bg-muted/40"
            >
                <span className={cn('flex h-7 w-7 shrink-0 items-center justify-center rounded-full', look.badge)}>
                    {look.icon}
                </span>
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium text-foreground">
                        {appointment.company?.name ?? 'Contractor'}
                    </p>
                    <p className="truncate text-[11px] text-muted-foreground">
                        {look.word} · {serviceOf(appointment)}
                    </p>
                </div>
                {/* "just now" read a future date as the present: what is ahead shows its day, where the job is. */}
                <span className="shrink-0 text-[11px] text-muted-foreground tabular-nums">
                    {whenOf(kind, appointment)}
                </span>
            </a>
        </motion.li>
    );
}
