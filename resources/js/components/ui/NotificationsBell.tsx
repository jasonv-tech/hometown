import { useEffect, useRef, useState, type ReactElement } from 'react';
import { Bell } from 'lucide-react';
import * as DropdownPrimitive from '@radix-ui/react-dropdown-menu';
import { cn } from '@/lib/utils';
import { formatAppointmentTime } from '@/lib/formatters';
import { readJson } from '@/lib/json';

interface NotificationItem {
    id: number;
    title?: string;
    message?: string;
    body?: string;
    date?: string;
    created_at?: string;
    read?: boolean;
    read_at?: string | null;
    appointment_id?: number | null;
    chatroom_id?: number | null;
    url?: string | null;
}

const isUnread = (n: NotificationItem): boolean => (n.read_at ? false : n.read === false || n.read == null);

interface Loaded {
    items: NotificationItem[] | null;
    unread: number | null;
}

/** The latest notifications, read each time the menu opens; a closed menu stops the request. */
function useNotifications(endpoint: string, onUnread: (count: number) => void): NotificationItem[] | null {
    const [loaded, setLoaded] = useState<Loaded>({ items: null, unread: null });
    const unreadRef = useRef(onUnread);
    useEffect(() => {
        unreadRef.current = onUnread;
    });
    useEffect(() => {
        const abort = new AbortController();
        const load = async (): Promise<void> => {
            try {
                const r = await fetch(endpoint, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: abort.signal,
                });
                const data = r.ok ? await readJson<NotificationsReply>(r) : { notifications: [] };
                const items = data.notifications ?? data.data ?? [];
                const unread =
                    typeof data.unread_count === 'number' ? data.unread_count : items.filter(isUnread).length;
                setLoaded({ items, unread });
                unreadRef.current(unread);
            } catch {
                if (!abort.signal.aborted) setLoaded({ items: [], unread: null });
            }
        };
        void load();
        return () => {
            abort.abort();
        };
    }, [endpoint]);
    return loaded.items;
}

interface NotificationsReply {
    notifications?: NotificationItem[];
    data?: NotificationItem[];
    unread_count?: number;
}

function NotificationList({
    endpoint,
    unread,
    onUnread,
}: {
    endpoint: string;
    unread: number;
    onUnread: (n: number) => void;
}): ReactElement {
    const items = useNotifications(endpoint, onUnread);
    let body: ReactElement;
    if (items === null) body = <p className="p-6 text-center text-sm text-muted-foreground">Loading…</p>;
    else if (items.length === 0)
        body = <p className="p-6 text-center text-sm text-muted-foreground">You're all caught up.</p>;
    else body = <GroupedNotifications items={items.slice(0, 15)} />;
    return (
        <>
            <div className="flex items-center justify-between border-b border-border px-4 py-3">
                <p className="text-sm font-semibold text-foreground">Notifications</p>
                {unread > 0 ? <span className="text-xs text-muted-foreground">{unread} unread</span> : null}
            </div>
            <div className="max-h-[360px] overflow-y-auto">{body}</div>
        </>
    );
}

export function NotificationsBell({ endpoint = '/portal/api/notifications' }: { endpoint?: string }): ReactElement {
    const [unread, setUnread] = useState(0);
    return (
        <DropdownPrimitive.Root>
            <DropdownPrimitive.Trigger
                className="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground md:h-9 md:w-9"
                aria-label="Notifications"
            >
                <Bell className="h-4 w-4" />
                {unread > 0 ? (
                    <span className="absolute -top-0.5 -right-0.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-destructive px-1 text-[10px] font-semibold text-white ring-1 ring-background">
                        {unread > 9 ? '9+' : unread}
                    </span>
                ) : null}
            </DropdownPrimitive.Trigger>
            <DropdownPrimitive.Portal>
                <DropdownPrimitive.Content
                    align="end"
                    sideOffset={8}
                    className="z-50 w-80 overflow-hidden rounded-xl border border-border bg-card shadow-xl"
                >
                    <NotificationList endpoint={endpoint} unread={unread} onUnread={setUnread} />
                </DropdownPrimitive.Content>
            </DropdownPrimitive.Portal>
        </DropdownPrimitive.Root>
    );
}

function groupByDay(items: NotificationItem[]): { label: string; items: NotificationItem[] }[] {
    const now = new Date();
    const today = now.toDateString();
    const yesterday = new Date(now.getTime() - 86400000).toDateString();
    const groups = new Map<string, NotificationItem[]>();

    for (const item of items) {
        const date = new Date(item.date ?? item.created_at ?? '');
        const ds = date.toDateString();
        const label = ds === today ? 'Today' : ds === yesterday ? 'Yesterday' : 'Earlier';
        groups.set(label, [...(groups.get(label) ?? []), item]);
    }

    return Array.from(groups.entries()).map(([label, items]) => ({ label, items }));
}

function GroupedNotifications({ items }: { items: NotificationItem[] }): ReactElement {
    const groups = groupByDay(items);
    return (
        <div>
            {groups.map((group) => (
                <div key={group.label}>
                    <div className="sticky top-0 bg-card px-4 py-1.5">
                        <p className="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">
                            {group.label}
                        </p>
                    </div>
                    <ul className="divide-y divide-border">
                        {group.items.map((n) => {
                            // The server knows whose portal the reader is in, so it builds each link.
                            const href = n.url ?? null;
                            return (
                                <li key={n.id} className={cn('px-4 py-3', isUnread(n) && 'bg-muted')}>
                                    {href ? (
                                        <a href={href} className="block">
                                            <Row item={n} />
                                        </a>
                                    ) : (
                                        <Row item={n} />
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </div>
    );
}

function Row({ item }: { item: NotificationItem }): ReactElement {
    const body = item.body ?? item.message;
    const when = item.date ?? item.created_at;
    return (
        <>
            {item.title ? <p className="text-sm font-medium text-foreground">{item.title}</p> : null}
            {body ? <p className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">{body}</p> : null}
            {when ? (
                <p className="mt-1 text-[11px] text-muted-foreground">
                    {formatAppointmentTime(when, {
                        month: 'short',
                        day: 'numeric',
                        hour: 'numeric',
                        minute: '2-digit',
                    })}
                </p>
            ) : null}
        </>
    );
}
