import type { ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { UserAvatarButton } from '@/web/components/social/UserAvatarButton';
import { clientName, jobLine, when, type Thread } from './threads';
import type { Threads } from './useThreads';

/** Unread rows read bolder: name, time and last line. */
const TONES = {
    unread: { name: 'font-semibold', time: 'font-semibold text-foreground', line: 'text-foreground' },
    read: { name: 'font-medium', time: 'text-muted-foreground', line: 'text-muted-foreground' },
};

function RowText({ t, tone, unread }: { t: Thread; tone: (typeof TONES)['read']; unread: boolean }): ReactElement {
    return (
        <div className="min-w-0 flex-1">
            <div className="flex items-baseline justify-between gap-2">
                <p className={cn('truncate text-sm text-foreground', tone.name)}>{clientName(t)}</p>
                <span
                    className={cn(
                        'shrink-0 text-xs tabular-nums',
                        unread ? 'font-semibold text-foreground' : 'text-muted-foreground',
                    )}
                >
                    {when(t.last_message?.created_at)}
                </span>
            </div>
            <p className="truncate text-xs text-muted-foreground">{jobLine(t)}</p>
            <div className="flex items-center gap-2">
                <p
                    className={cn(
                        'min-w-0 flex-1 truncate text-xs',
                        unread ? 'text-foreground' : 'text-muted-foreground',
                    )}
                >
                    {t.last_message?.content ?? 'No messages yet'}
                </p>
                {unread && <span className="size-2 shrink-0 rounded-full bg-primary" aria-label="Unread" role="img" />}
            </div>
        </div>
    );
}

function ThreadRow({ t, active, onOpen }: { t: Thread; active: boolean; onOpen: () => void }): ReactElement {
    const unread = Boolean(t.unread);
    const tone = TONES[unread ? 'unread' : 'read'];
    return (
        <li>
            <button
                type="button"
                onClick={onOpen}
                aria-current={active ? 'true' : undefined}
                className={cn(
                    'flex w-full items-center gap-3 border-b border-border px-4 py-3 text-left transition-colors',
                    active ? 'bg-muted' : 'hover:bg-muted/50',
                )}
            >
                <UserAvatarButton
                    userId={t.client?.id ?? null}
                    name={clientName(t)}
                    avatarUrl={t.client?.profile_picture}
                    size="md"
                />
                <RowText t={t} tone={tone} unread={unread} />
            </button>
        </li>
    );
}

function OlderButton({ list }: { list: Threads }): ReactElement {
    return (
        <li className="p-3">
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="w-full"
                loading={list.loadingOlder}
                onClick={() => void list.loadOlder()}
            >
                Show older conversations
            </Button>
            {list.olderFailed && (
                <p role="alert" className="mt-2 text-center text-xs text-destructive">
                    We couldn’t load them. Try again.
                </p>
            )}
        </li>
    );
}

/** The left column: search, the conversations, and older ones on demand. */
export default function ThreadList({
    list,
    shown,
    filter,
    setFilter,
    activeId,
    onOpen,
    noConversationWith,
}: {
    list: Threads;
    shown: Thread[];
    filter: string;
    setFilter: (filter: string) => void;
    activeId: number | null;
    onOpen: (id: number) => void;
    noConversationWith: string | null;
}): ReactElement {
    return (
        <aside
            className={cn(
                'flex min-h-0 flex-col border-border md:border-r',
                activeId != null ? 'hidden md:flex' : 'flex',
            )}
        >
            <div className="border-b border-border p-3">
                <Input
                    placeholder="Search by customer or job"
                    aria-label="Search conversations"
                    value={filter}
                    onChange={(e) => {
                        setFilter(e.target.value);
                    }}
                />
            </div>
            {noConversationWith && (
                <p role="status" className="border-b border-border bg-muted/60 px-4 py-3 text-sm text-foreground">
                    You don’t have a conversation with {noConversationWith} yet. One starts when they book a job with
                    you.
                </p>
            )}
            <ul className="min-h-0 flex-1 overflow-y-auto">
                {shown.length === 0 ? (
                    <li className="p-6 text-sm text-muted-foreground">
                        {list.threads.length === 0
                            ? 'When a customer books with you or texts your line, the conversation shows up here.'
                            : 'No conversation matches that search.'}
                    </li>
                ) : (
                    shown.map((t) => (
                        <ThreadRow
                            key={t.id}
                            t={t}
                            active={t.id === activeId}
                            onOpen={() => {
                                onOpen(t.id);
                            }}
                        />
                    ))
                )}
                {list.hasMore && !filter && <OlderButton list={list} />}
            </ul>
        </aside>
    );
}
