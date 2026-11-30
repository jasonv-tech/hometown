import { useState, type ReactElement } from 'react';
import axios from 'axios';
import { AlertCircle, CheckCircle, Clock, MessageCircle, Send, XCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { useConfirm } from '@/components/ui/ConfirmDialog';
import { formatAppointmentTime, formatRelativeTime } from '@/lib/formatters';
import { StatusPill } from './TicketList';
import { CLOSED_NOTES, takesReplies, type TicketDetail as Detail, type TicketMessage } from './ticketStatus';

type Confirm = ReturnType<typeof useConfirm>['confirm'];

const CANCEL = {
    title: 'Cancel this ticket?',
    description: 'Our team won’t answer it. You can open a new one anytime.',
    confirmLabel: 'Cancel ticket',
    cancelLabel: 'Keep it',
    variant: 'danger' as const,
};
const CLOSE = {
    title: 'Close this ticket?',
    description: 'It moves to Closed. If you need more help later, open a new ticket.',
    confirmLabel: 'Close ticket',
    variant: 'info' as const,
};

/**
 * One action for where the ticket is: a question nobody answered yet can be withdrawn; an answered one is closed.
 * Either asks first, then reloads the ticket and the list.
 */
function TicketAction({
    ticket,
    confirm,
    onDone,
}: {
    ticket: Detail;
    confirm: Confirm;
    onDone: () => void;
}): ReactElement | null {
    const [busy, setBusy] = useState(false);
    const cancelling = ticket.status === 'open';
    if (!cancelling && ticket.status !== 'in_progress') return null;

    const act = async () => {
        if (!(await confirm(cancelling ? CANCEL : CLOSE))) return;
        setBusy(true);
        try {
            await axios.post(`/portal/api/support/${String(ticket.id)}/${cancelling ? 'cancel' : 'close'}`);
            onDone();
        } catch {
            // The ticket keeps its status; the button stays to try again.
        } finally {
            setBusy(false);
        }
    };

    const Icon = cancelling ? XCircle : CheckCircle;
    return (
        <div className="mt-4 flex gap-2">
            <Button variant={cancelling ? 'outline' : 'soft'} size="sm" onClick={() => void act()} loading={busy}>
                {busy ? (
                    cancelling ? (
                        'Cancelling…'
                    ) : (
                        'Closing…'
                    )
                ) : (
                    <>
                        <Icon className="h-4 w-4" />
                        {cancelling ? 'Cancel ticket' : 'Close ticket'}
                    </>
                )}
            </Button>
        </div>
    );
}

function Thread({ messages }: { messages: TicketMessage[] }): ReactElement {
    if (messages.length === 0) {
        return (
            <div className="py-8 text-center text-muted-foreground">
                <MessageCircle className="mx-auto mb-2 h-8 w-8 opacity-50" />
                <p>No replies yet</p>
            </div>
        );
    }
    return (
        <>
            {messages.map((msg) => (
                <div
                    key={msg.id}
                    className={`max-w-[85%] rounded-lg bg-muted p-3 ${msg.is_from_support ? 'ml-auto' : 'mr-auto'}`}
                >
                    <div className="mb-1 flex items-center justify-between gap-2">
                        <span className="text-sm font-medium">
                            {msg.user?.first_name} {msg.user?.last_name}
                            {msg.is_from_support && (
                                <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-xs text-foreground">
                                    Support
                                </span>
                            )}
                        </span>
                        <span className="text-xs text-muted-foreground">{formatRelativeTime(msg.created_at)}</span>
                    </div>
                    <p className="text-sm whitespace-pre-wrap">{msg.message}</p>
                </div>
            ))}
        </>
    );
}

function ReplyBox({ ticketId, onSent }: { ticketId: number; onSent: () => void }): ReactElement {
    const [replyText, setReplyText] = useState('');
    const [sending, setSending] = useState(false);
    const send = async () => {
        if (!replyText.trim()) return;
        setSending(true);
        try {
            await axios.post(`/portal/api/support/${String(ticketId)}/reply`, { message: replyText.trim() });
            setReplyText('');
            onSent();
        } catch {
            // The reply stays in the box to send again.
        } finally {
            setSending(false);
        }
    };
    return (
        <div className="border-t border-border p-4">
            <div className="flex gap-2">
                <label htmlFor="reply-input" className="sr-only">
                    Type your reply
                </label>
                <Input
                    id="reply-input"
                    value={replyText}
                    onChange={(e) => {
                        setReplyText(e.target.value);
                    }}
                    placeholder="Type your reply…"
                    className="h-10 flex-1"
                    onKeyDown={(e) => {
                        if (e.key === 'Enter') void send();
                    }}
                />
                <Button
                    onClick={() => void send()}
                    disabled={!replyText.trim()}
                    loading={sending}
                    size="icon-lg"
                    aria-label="Send reply"
                >
                    {!sending && <Send className="h-4 w-4" />}
                </Button>
            </div>
        </div>
    );
}

function Summary({
    ticket,
    confirm,
    onChanged,
}: {
    ticket: Detail;
    confirm: Confirm;
    onChanged: () => void;
}): ReactElement {
    const open = takesReplies(ticket);
    return (
        <div className="border-b border-border p-4">
            <div className="mb-2 flex items-start justify-between">
                <span className="text-sm text-muted-foreground">#{ticket.id}</span>
                <StatusPill status={ticket.status} />
            </div>
            <h3 className="mb-2 text-lg font-semibold">{ticket.subject}</h3>
            <p className="mb-3 text-sm text-muted-foreground">{ticket.message}</p>
            <div className="flex items-center gap-4 text-xs text-muted-foreground">
                <span className="flex items-center gap-1">
                    <Clock className="h-3 w-3" />
                    {/* Month, day and time where the business is: "Sep 25, 8:15 PM". */}
                    {formatAppointmentTime(ticket.created_at, {
                        month: 'short',
                        day: 'numeric',
                        hour: 'numeric',
                        minute: '2-digit',
                    })}
                </span>
            </div>
            {open ? (
                <TicketAction ticket={ticket} confirm={confirm} onDone={onChanged} />
            ) : (
                <div
                    className="mt-4 flex items-center gap-2 rounded-lg bg-muted p-3 text-sm text-muted-foreground"
                    role="status"
                >
                    <AlertCircle className="h-4 w-4 shrink-0" />
                    {CLOSED_NOTES[ticket.status] ?? 'This ticket is closed. For anything else, open a new ticket.'}
                </div>
            )}
        </div>
    );
}

export default function TicketDetail({
    ticket,
    confirm,
    onChanged,
}: {
    ticket: Detail | null;
    confirm: Confirm;
    onChanged: () => void;
}): ReactElement {
    return (
        <section aria-label="Ticket details" className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="border-b border-border p-4">
                <h2 className="font-semibold">Ticket details</h2>
            </div>
            {ticket ? (
                <div className="flex h-[600px] flex-col">
                    <Summary ticket={ticket} confirm={confirm} onChanged={onChanged} />
                    <div className="flex-1 space-y-3 overflow-y-auto p-4">
                        <Thread messages={ticket.messages ?? []} />
                    </div>
                    {takesReplies(ticket) && <ReplyBox ticketId={ticket.id} onSent={onChanged} />}
                </div>
            ) : (
                <div className="p-8 text-center text-muted-foreground">
                    <MessageCircle className="mx-auto mb-4 h-12 w-12 opacity-50" />
                    <p>Select a ticket to view details</p>
                </div>
            )}
        </section>
    );
}
