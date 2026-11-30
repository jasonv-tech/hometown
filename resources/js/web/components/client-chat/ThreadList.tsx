import type { ReactElement } from 'react';
import { CalendarClock, MessageSquare } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatRelativeTime } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { ThreadLite } from './types';
import type { Tab } from './useClientThread';

const STATUS_LABELS: Record<string, string | undefined> = {
    scheduled: 'Scheduled',
    on_route: 'On the way',
    arrived: 'Arrived',
    in_progress: 'In progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

/** Homie's mark for the assistant; the pro's logo or initials for a service thread. */
export function ThreadAvatar({ thread, large = false }: { thread: ThreadLite; large?: boolean }): ReactElement {
    const size = large ? 'h-10 w-10' : 'h-9 w-9';
    if (thread.is_ai_chat) {
        return (
            <div className={cn(size, 'flex shrink-0 items-center justify-center rounded-lg bg-muted text-foreground')}>
                <MessageSquare className="h-4 w-4" />
            </div>
        );
    }
    const logo = thread.appointment?.provider_avatar;
    if (logo) return <img src={logo} alt={thread.chat_name} className={cn(size, 'shrink-0 rounded-lg object-cover')} />;
    const initials = thread.chat_name
        .split(' ')
        .filter(Boolean)
        .map((w) => w[0]?.toUpperCase())
        .slice(0, 2)
        .join('');
    return (
        <div
            className={cn(
                size,
                'flex shrink-0 items-center justify-center rounded-lg bg-muted text-xs font-semibold text-foreground',
            )}
        >
            {initials || 'C'}
        </div>
    );
}

function TabButton({
    active,
    label,
    count,
    onClick,
}: {
    active: boolean;
    label: string;
    count: number;
    onClick: () => void;
}): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                active ? 'bg-muted text-foreground' : 'text-muted-foreground hover:bg-muted',
            )}
        >
            <MessageSquare className="h-3.5 w-3.5" /> {label}
            {count > 0 && <span className="text-muted-foreground tabular-nums">{count}</span>}
        </button>
    );
}

function ThreadRow({
    thread,
    active,
    onOpen,
}: {
    thread: ThreadLite;
    active: boolean;
    onOpen: () => void;
}): ReactElement {
    const status = thread.appointment?.status;
    return (
        <li>
            <button
                type="button"
                onClick={onOpen}
                className={cn(
                    'flex w-full items-start gap-3 px-3 py-3 text-left transition-colors hover:bg-muted',
                    active && 'bg-muted',
                )}
            >
                <ThreadAvatar thread={thread} />
                <div className="min-w-0 flex-1">
                    <div className="flex items-center justify-between gap-2">
                        <p className="truncate text-sm font-medium text-foreground">{thread.chat_name}</p>
                        {thread.last_message_at && (
                            <span className="shrink-0 text-[11px] text-muted-foreground">
                                {formatRelativeTime(thread.last_message_at)}
                            </span>
                        )}
                    </div>
                    <p className="line-clamp-1 text-xs text-muted-foreground">
                        {thread.last_message ?? 'New conversation'}
                    </p>
                    {status && (
                        <div className="mt-1 flex items-center gap-1 text-[11px] text-muted-foreground">
                            <CalendarClock className="h-3 w-3" />
                            <span>{STATUS_LABELS[status] ?? status}</span>
                        </div>
                    )}
                </div>
            </button>
        </li>
    );
}

function NoThreads({ tab }: { tab: Tab }): ReactElement {
    return (
        <div className="flex flex-col items-center gap-2 px-4 py-4 text-center">
            <MessageSquare className="h-8 w-8 text-muted-foreground" />
            <p className="text-sm font-medium text-foreground">
                {tab === 'ai' ? 'No conversations yet' : 'No service conversations yet'}
            </p>
            <p className="text-xs text-muted-foreground">
                {tab === 'ai'
                    ? 'Tell Homie what you need, and it offers a pro who covers your ZIP.'
                    : 'Once you book, your conversations with your pro show up here.'}
            </p>
        </div>
    );
}

/** The left column: Homie's conversations and the ones with pros, in two tabs. */
export default function ThreadList({
    threads,
    tab,
    setTab,
    activeId,
    hidden,
    onOpen,
    onNew,
}: {
    threads: ThreadLite[];
    tab: Tab;
    setTab: (tab: Tab) => void;
    activeId: number | undefined;
    hidden: boolean;
    onOpen: (thread: ThreadLite) => void;
    onNew: () => void;
}): ReactElement {
    const aiThreads = threads.filter((t) => t.is_ai_chat);
    const serviceThreads = threads.filter((t) => !t.is_ai_chat);
    const visible = tab === 'ai' ? aiThreads : serviceThreads;
    return (
        <aside
            className={cn(
                'flex flex-col border-r border-border bg-card',
                'w-full lg:w-80',
                hidden ? 'hidden lg:flex' : 'flex',
            )}
        >
            {/* h-16 on both columns' headers, so their bottom lines meet. */}
            <div className="flex h-16 shrink-0 items-center gap-2 border-b border-border px-3">
                <TabButton
                    active={tab === 'ai'}
                    label="Homie"
                    count={aiThreads.length}
                    onClick={() => {
                        setTab('ai');
                    }}
                />
                <TabButton
                    active={tab === 'services'}
                    label="Services"
                    count={serviceThreads.length}
                    onClick={() => {
                        setTab('services');
                    }}
                />
            </div>
            {tab === 'ai' && (
                <div className="border-b border-border p-3">
                    <Button onClick={onNew} size="sm" className="w-full gap-2">
                        <MessageSquare className="h-3.5 w-3.5" /> New conversation
                    </Button>
                </div>
            )}
            <div className="min-h-0 flex-1 overflow-y-auto">
                {visible.length === 0 ? (
                    <NoThreads tab={tab} />
                ) : (
                    <ul className="py-1">
                        {visible.map((t) => (
                            <ThreadRow
                                key={t.id}
                                thread={t}
                                active={activeId === t.id}
                                onOpen={() => {
                                    onOpen(t);
                                }}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </aside>
    );
}
