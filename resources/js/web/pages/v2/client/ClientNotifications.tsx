import type { ReactElement } from 'react';
import React, { useMemo, useState } from 'react';
import {
    Ban,
    Bell,
    CalendarCheck,
    CalendarClock,
    CalendarX2,
    Check,
    CheckCheck,
    CheckCircle2,
    Hammer,
    MessageSquare,
    Receipt,
    Star,
    Tag,
    Truck,
    UserCheck,
} from 'lucide-react';
import { motion } from 'framer-motion';
import { fadeIn, listStagger, listItem } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { clientNavGroups } from '@/components/layouts/clientNav';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import { api } from '@/lib/api';
import { formatDateTime, formatRelativeTime } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { PortalPageProps } from '@/types/user';

interface NotificationEntry {
    id: number;
    type: string | null;
    /** What a message brought (price, openings, booked, cancelled, message) or what happened to a job (done, declined…). */
    kind: string | null;
    /** What happened and to which job: "Price: Gutter cleaning", "Done: Gutter cleaning". */
    title: string | null;
    message: string | null;
    /** Where it leads, worked out by the server; none when there is nothing to open. */
    link: string | null;
    is_read: boolean;
    sent_at: string | null;
}

interface Stats {
    unread: number;
    total: number;
}

/** One look for each thing a notice can bring, so a price is told from a booking, and a finished job from a cancelled one, at a glance. */
const KIND_ICONS: Record<string, React.ReactNode | undefined> = {
    price: <Tag className="h-4 w-4" />,
    openings: <CalendarClock className="h-4 w-4" />,
    booked: <CalendarCheck className="h-4 w-4" />,
    moved: <CalendarClock className="h-4 w-4" />,
    reminder: <Bell className="h-4 w-4" />,
    pro: <UserCheck className="h-4 w-4" />,
    on_the_way: <Truck className="h-4 w-4" />,
    started: <Hammer className="h-4 w-4" />,
    done: <CheckCircle2 className="h-4 w-4" />,
    review: <Star className="h-4 w-4" />,
    cancelled: <CalendarX2 className="h-4 w-4" />,
    declined: <Ban className="h-4 w-4" />,
    message: <MessageSquare className="h-4 w-4" />,
};

/** By the words in an older notice's type, when it carries no kind. */
const TYPE_ICONS: [string[], React.ReactNode][] = [
    [['appointment', 'schedule'], <CalendarClock key="schedule" className="h-4 w-4" />],
    [['invoice', 'payment'], <Receipt key="payment" className="h-4 w-4" />],
    [['message', 'chat'], <MessageSquare key="chat" className="h-4 w-4" />],
    [['ai'], <Star key="ai" className="h-4 w-4" />],
];

function iconFor(type: string | null, kind: string | null): React.ReactNode {
    const byKind = kind ? KIND_ICONS[kind] : undefined;
    if (byKind) return byKind;
    const t = (type ?? '').toLowerCase();
    return TYPE_ICONS.find(([words]) => words.some((w) => t.includes(w)))?.[1] ?? <Bell className="h-4 w-4" />;
}

function getTimeGroup(sentAt: string | null): TimeGroup {
    if (!sentAt) return 'older';
    const now = new Date();
    const date = new Date(sentAt);
    const diffMs = now.getTime() - date.getTime();
    const diffDays = diffMs / (1000 * 60 * 60 * 24);
    if (diffDays < 1 && now.getDate() === date.getDate()) return 'today';
    if (diffDays < 7) return 'week';
    return 'older';
}

type TimeGroup = 'today' | 'week' | 'older';

const GROUPS: { key: TimeGroup; label: string }[] = [
    { key: 'today', label: 'Today' },
    { key: 'week', label: 'This week' },
    { key: 'older', label: 'Older' },
];

/** Today, this week and older, each only when it has a notice. */
function groupsOf(items: NotificationEntry[]): { key: TimeGroup; label: string; items: NotificationEntry[] }[] {
    return GROUPS.map((g) => ({ ...g, items: items.filter((n) => getTimeGroup(n.sent_at) === g.key) })).filter(
        (g) => g.items.length > 0,
    );
}

/** Today reads "2h ago"; an older one gives its day and hour, so two replies on one day can be told apart. */
function whenOf(sentAt: string | null): string {
    if (!sentAt) return '';
    return getTimeGroup(sentAt) === 'today' ? formatRelativeTime(sentAt) : formatDateTime(sentAt);
}

function NoticeText({ n }: { n: NotificationEntry }): ReactElement {
    return (
        <div className="min-w-0 flex-1">
            {n.title ? <p className="text-sm font-semibold text-foreground">{n.title}</p> : null}
            <p
                className={cn(
                    'line-clamp-2 text-sm text-foreground',
                    !n.is_read && !n.title && 'font-medium',
                    n.title && 'text-muted-foreground',
                )}
            >
                {n.message ?? n.type ?? 'Update'}
            </p>
            <p className="mt-0.5 text-xs text-muted-foreground">{whenOf(n.sent_at)}</p>
        </div>
    );
}

function NoticeRow({ n, onRead }: { n: NotificationEntry; onRead: (id: number) => void }): ReactElement {
    const inner = (
        <div className={cn('flex items-start gap-3 px-6 py-4 transition-colors', !n.is_read && 'bg-muted')}>
            <div
                className={cn(
                    'rounded-lg p-2',
                    n.is_read ? 'bg-muted text-muted-foreground' : 'bg-muted text-foreground',
                )}
            >
                {iconFor(n.type, n.kind)}
            </div>
            <NoticeText n={n} />
            {n.is_read ? null : (
                <button
                    type="button"
                    aria-label="Mark as read"
                    onClick={(e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        onRead(n.id);
                    }}
                    className="flex size-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    <Check className="h-4 w-4" />
                </button>
            )}
        </div>
    );
    if (!n.link) return <div className="transition-colors hover:bg-muted/50">{inner}</div>;
    return (
        <a
            href={n.link}
            onClick={() => {
                if (!n.is_read) onRead(n.id);
            }}
            className="block transition-colors hover:bg-muted/50"
        >
            {inner}
        </a>
    );
}

function subtitleOf(stats: Stats): string {
    if (stats.total === 0) return 'Updates about your appointments and messages.';
    return stats.unread > 0 ? `${String(stats.unread)} unread` : 'All read';
}

export default function ClientNotifications({ user, profileContext }: PortalPageProps): ReactElement {
    const initial = usePageProps<NotificationEntry[]>('notifications', []);
    const initialStats = usePageProps<Stats>('stats', { unread: 0, total: 0 });
    const [items, setItems] = useState(initial);
    const [stats, setStats] = useState(initialStats);

    const markRead = async (id: number) => {
        setItems((prev) => prev.map((n) => (n.id === id ? { ...n, is_read: true } : n)));
        setStats((s) => ({ ...s, unread: Math.max(0, s.unread - 1) }));
        await api.post(`/portal/client/notifications/${String(id)}/read`);
    };

    const markAllRead = async () => {
        setItems((prev) => prev.map((n) => ({ ...n, is_read: true })));
        setStats((s) => ({ ...s, unread: 0 }));
        await api.post('/portal/client/notifications/read-all');
    };

    const grouped = useMemo(() => groupsOf(items), [items]);
    const read = (id: number): void => {
        void markRead(id);
    };

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="client-notifications"
            navigation={clientNavGroups}
            homeHref="/portal/client"
            profileLabel="Customer"
            eyebrow="INBOX"
            title="Notifications"
            subtitle={subtitleOf(stats)}
            actions={
                stats.unread > 0 ? (
                    <Button size="sm" variant="outline" onClick={() => void markAllRead()} className="gap-1">
                        <CheckCheck className="h-4 w-4" /> Mark all read
                    </Button>
                ) : null
            }
        >
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                {items.length === 0 ? (
                    <Card className="shadow-sm">
                        <CardContent className="flex flex-col items-center gap-2 py-4 text-center">
                            <Bell className="h-8 w-8 text-muted-foreground" />
                            <p className="text-base font-semibold text-foreground">You're all caught up</p>
                            <p className="text-sm text-muted-foreground">New alerts show up here as they happen.</p>
                        </CardContent>
                    </Card>
                ) : (
                    <motion.div className="space-y-3" variants={listStagger} initial="hidden" animate="visible">
                        {grouped.map((group) => (
                            <motion.div key={group.key} variants={listItem}>
                                <h3 className="mb-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    {group.label}
                                </h3>
                                <Card className="overflow-hidden shadow-sm">
                                    <CardContent className="divide-y divide-border p-0">
                                        {group.items.map((n) => (
                                            <NoticeRow key={n.id} n={n} onRead={read} />
                                        ))}
                                    </CardContent>
                                </Card>
                            </motion.div>
                        ))}
                    </motion.div>
                )}
            </motion.div>
        </PageShell>
    );
}
