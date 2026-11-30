import type { ReactElement } from 'react';
import { IconMessages } from '@/components/icons';
import { groupMessagesByDay } from '@/lib/chatDateSeparators';
import { cn } from '@/lib/utils';
import { MarkdownText } from '@/utils/parseMarkdown';
import { clientName, clockOf, type Message, type Thread } from './threads';

/** A STOP or START the customer texted, said as what they did. */
function KeywordNote({ m, thread }: { m: Message; thread: Thread }): ReactElement {
    const who = clientName(thread, 'The customer');
    const what = m.keyword === 'opt_out' ? 'Texts to them are off.' : 'Texts to them are back on.';
    return (
        <div className="flex justify-center py-1">
            <p className="max-w-[85%] rounded-lg border border-border bg-card px-3 py-1.5 text-center text-xs text-muted-foreground">
                {who} replied “{m.content.trim()}”. {what} <span className="tabular-nums">{clockOf(m.created_at)}</span>
            </p>
        </div>
    );
}

function Bubble({ m, mine }: { m: Message; mine: boolean }): ReactElement {
    return (
        <div className={cn('flex', mine ? 'justify-end' : 'justify-start')}>
            <div
                className={cn(
                    'max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm md:max-w-[70%]',
                    mine ? 'bg-primary text-primary-foreground' : 'border border-border bg-card text-foreground',
                )}
            >
                {m.author && (
                    <p className="mb-0.5 text-[11px] font-semibold text-primary-foreground/80">
                        Sent by {m.author} for you
                    </p>
                )}
                <MarkdownText
                    text={m.content}
                    className="text-sm leading-relaxed break-words [&_strong]:font-semibold"
                />
                <p
                    className={cn(
                        'mt-1 text-[11px] tabular-nums',
                        mine ? 'text-primary-foreground/80' : 'text-muted-foreground',
                    )}
                >
                    {clockOf(m.created_at)}
                </p>
            </div>
        </div>
    );
}

function NoMessages({ thread }: { thread: Thread }): ReactElement {
    return (
        <div className="mx-auto mt-8 flex max-w-sm flex-col items-center text-center">
            <IconMessages size={32} stroke={1.5} className="mb-2 text-muted-foreground" aria-hidden="true" />
            <p className="text-sm text-muted-foreground">
                {/* The invitation fits a visit still ahead, not one that passed or was called off. */}
                {thread.appointment?.coming_up
                    ? 'No messages yet. Introduce yourself and confirm the details of the job.'
                    : 'No messages yet.'}
            </p>
        </div>
    );
}

/** The conversation day by day: the business on the right, the customer on the left. */
export default function MessageList({
    thread,
    messages,
    loading,
    failed,
    userId,
}: {
    thread: Thread;
    messages: Message[];
    loading: boolean;
    failed: boolean;
    userId: number | undefined;
}): ReactElement {
    if (loading) return <p className="text-center text-sm text-muted-foreground">Loading the conversation…</p>;
    if (failed) {
        return (
            <p role="alert" className="text-center text-sm text-muted-foreground">
                We couldn’t load this conversation. Refresh the page to try again.
            </p>
        );
    }
    if (messages.length === 0) return <NoMessages thread={thread} />;
    return (
        <div className="space-y-2">
            {groupMessagesByDay(messages).flatMap((group) => [
                <div key={`sep-${group.key}`} className="flex items-center justify-center py-1">
                    <span className="rounded-full bg-muted px-3 py-1 text-[11px] font-medium text-muted-foreground">
                        {group.label}
                    </span>
                </div>,
                ...group.items.map((m) =>
                    m.keyword ? (
                        <KeywordNote key={m.id} m={m} thread={thread} />
                    ) : (
                        <Bubble
                            key={m.id}
                            m={m}
                            mine={m.side ? m.side === 'business' : m.user_id != null && m.user_id === userId}
                        />
                    ),
                ),
            ])}
        </div>
    );
}
