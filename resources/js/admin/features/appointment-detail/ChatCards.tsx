import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Textarea } from '@/admin/ui/textarea';
import { formatRelative } from '@/admin/lib/formatters';
import { appointmentStatus } from '@/admin/lib/appointment-status';
import type { AppointmentDetailProps, HistoryEntry } from './appointment';
import { FadingScroll, MessageBubble, isCustomer } from './chatContent';

type JobChat = NonNullable<AppointmentDetailProps['chat']>;
type HomieChat = NonNullable<AppointmentDetailProps['ai_chat']>;
type Attachment = HomieChat['messages'][number]['attachments'][number];

/** The team writes to the customer in their portal chat, on a job Hometown itself is doing. */
function Reply({ appointmentId }: { appointmentId: number }): ReactElement {
    const [chatDraft, setChatDraft] = React.useState('');
    const [chatSending, setChatSending] = React.useState(false);
    const send = (): void => {
        const text = chatDraft.trim();
        if (!text) return;
        setChatSending(true);
        router.post(
            `/dashboard/v2/appointments/${String(appointmentId)}/chat`,
            { message: text },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setChatDraft('');
                    toast.success('Message sent to the customer.');
                },
                onError: (errors) => {
                    toast.error(Object.values(errors)[0] ?? 'We couldn’t send it. Try again.');
                },
                onFinish: () => {
                    setChatSending(false);
                },
            },
        );
    };
    return (
        <div className="mt-3 border-t border-[hsl(var(--v2-border))] pt-3">
            <p className="mb-1 text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Reply to the customer
            </p>
            <Textarea
                value={chatDraft}
                onChange={(e) => {
                    setChatDraft(e.target.value);
                }}
                placeholder="Type a message. The customer will see this in their portal chat."
                rows={3}
                disabled={chatSending}
            />
            <div className="mt-2 flex justify-end">
                <Button size="sm" onClick={send} disabled={chatSending || chatDraft.trim() === ''}>
                    {chatSending ? 'Sending…' : 'Send to customer'}
                </Button>
            </div>
        </div>
    );
}

export function JobChatCard({
    chat,
    appointmentId,
    canReply,
}: {
    chat: JobChat;
    appointmentId: number;
    canReply: boolean;
}): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <CardTitle>
                    Conversation about the job
                    {chat.is_guest ? (
                        <Badge tone="neutral" className="ml-2">
                            Guest
                        </Badge>
                    ) : null}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <FadingScroll className="max-h-[480px] space-y-2 overflow-auto pr-1">
                    {chat.messages.map((m) => (
                        <MessageBubble key={m.id} role={m.role} content={m.content} createdAt={m.created_at} />
                    ))}
                </FadingScroll>
                {canReply ? <Reply appointmentId={appointmentId} /> : null}
            </CardContent>
        </Card>
    );
}

function Attachments({ attachments, role }: { attachments: Attachment[]; role: string }): ReactElement {
    return (
        <div className={`mt-1 flex max-w-[80%] flex-wrap gap-2 ${isCustomer(role) ? 'justify-end' : 'justify-start'}`}>
            {attachments.map((a) => {
                const isImage = a.mime_type?.startsWith('image/');
                const src = a.thumbnail_url ?? a.url;
                return (
                    <a
                        key={a.id}
                        href={a.url}
                        target="_blank"
                        rel="noreferrer"
                        className="block overflow-hidden rounded-[var(--v2-radius-sm)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))]"
                        title={a.original_name ?? 'attachment'}
                    >
                        {isImage ? (
                            <img
                                src={src}
                                alt={a.original_name ?? 'attachment'}
                                className="h-24 w-24 object-cover"
                                loading="lazy"
                            />
                        ) : (
                            <div className="flex h-24 w-24 items-center justify-center px-2 text-[10px] text-[hsl(var(--v2-fg-muted))]">
                                {a.original_name ?? 'file'}
                            </div>
                        )}
                    </a>
                );
            })}
        </div>
    );
}

export function HomieChatCard({ chat }: { chat: HomieChat }): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <CardTitle>
                    Conversation with Homie
                    {chat.is_guest ? (
                        <Badge tone="neutral" className="ml-2">
                            Guest at start
                        </Badge>
                    ) : null}
                    {chat.attachments_total > 0 ? (
                        <Badge tone="success" className="ml-2">
                            {chat.attachments_total} image
                            {chat.attachments_total === 1 ? '' : 's'}
                        </Badge>
                    ) : null}
                </CardTitle>
                <CardDescription>
                    {chat.linked
                        ? 'The conversation with Homie that booked this appointment.'
                        : 'The customer’s last conversation with Homie before this appointment. It isn’t linked to it, so it may be about another.'}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <FadingScroll className="max-h-[560px] space-y-2 overflow-auto pr-1">
                    {chat.messages.map((m) => (
                        <MessageBubble key={m.id} role={m.role} content={m.content} createdAt={m.created_at}>
                            {m.attachments.length > 0 ? (
                                <Attachments attachments={m.attachments} role={m.role} />
                            ) : null}
                        </MessageBubble>
                    ))}
                </FadingScroll>
            </CardContent>
        </Card>
    );
}

export function HistoryCard({ history }: { history: HistoryEntry[] }): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <CardTitle>History</CardTitle>
            </CardHeader>
            <CardContent>
                {history.length === 0 ? (
                    <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No history yet.</p>
                ) : (
                    <ul className="space-y-3 text-sm">
                        {history.map((h) => (
                            <li key={h.id} className="border-l-2 border-[hsl(var(--v2-primary))] pl-3">
                                <div className="flex items-center gap-2">
                                    <Badge tone={appointmentStatus(h.status).tone}>{h.status_label}</Badge>
                                    <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                        by {h.actor} · {h.created_at ? formatRelative(h.created_at) : '—'}
                                    </span>
                                </div>
                                {h.note ? <p className="mt-1 text-[hsl(var(--v2-fg))]">{h.note}</p> : null}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
