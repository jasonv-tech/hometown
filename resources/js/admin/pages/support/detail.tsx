import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Send, CheckCircle2, Lock } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Textarea } from '@/admin/ui/textarea';
import { formatRelative } from '@/admin/lib/formatters';
import { isSettled, prettyPriority, prettyStatus } from '@/admin/features/support/labels';

interface Props {
    ticket: {
        id: number;
        subject: string;
        message: string | null;
        status: string;
        priority: string;
        created_at: string;
        user: { id: number; first_name: string; last_name: string; email: string } | null;
        messages: {
            id: number;
            message: string;
            is_from_support: boolean;
            created_at: string;
            user: { first_name: string; last_name: string } | null;
        }[];
    };
}

type Ticket = Props['ticket'];

function TicketActions({ ticket }: { ticket: Ticket }): ReactElement {
    const transition = (action: 'resolve' | 'close'): void => {
        router.post(
            `/dashboard/v2/support/${String(ticket.id)}/${action}`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success(action === 'resolve' ? 'Resolved' : 'Closed'),
            },
        );
    };

    return (
        <div className="flex items-center gap-2">
            <Badge tone="primary">{prettyPriority(ticket.priority)}</Badge>
            <Badge tone="info">{prettyStatus(ticket.status)}</Badge>
            {!isSettled(ticket.status) ? (
                <>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            transition('resolve');
                        }}
                    >
                        <CheckCircle2 className="size-3.5" /> Resolve
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            transition('close');
                        }}
                    >
                        <Lock className="size-3.5" /> Close
                    </Button>
                </>
            ) : null}
        </div>
    );
}

function Thread({ ticket }: { ticket: Ticket }): ReactElement {
    return (
        <>
            <Card>
                <CardHeader>
                    <CardTitle>Original</CardTitle>
                    <CardDescription>
                        From {ticket.user ? `${ticket.user.first_name} ${ticket.user.last_name}` : '—'} ·{' '}
                        {formatRelative(ticket.created_at)}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <p className="text-sm whitespace-pre-line text-[hsl(var(--v2-fg))]">{ticket.message ?? '—'}</p>
                </CardContent>
            </Card>
            {ticket.messages.map((m) => (
                <Card key={m.id} className={m.is_from_support ? 'border-[hsl(var(--v2-primary))]' : ''}>
                    <CardHeader>
                        <CardDescription>
                            {m.user ? `${m.user.first_name} ${m.user.last_name}` : 'System'} ·{' '}
                            {formatRelative(m.created_at)}
                            {m.is_from_support ? (
                                <Badge tone="primary" className="ml-2">
                                    Support
                                </Badge>
                            ) : null}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p className="text-sm whitespace-pre-line">{m.message}</p>
                    </CardContent>
                </Card>
            ))}
        </>
    );
}

function ReplyForm({ ticketId }: { ticketId: number }): ReactElement {
    const { data, setData, processing, post, reset } = useForm<{ message: string }>({ message: '' });

    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        post(`/dashboard/v2/support/${String(ticketId)}/reply`, {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                toast.success('Reply sent');
            },
            onError: () => toast.error('We couldn’t send the reply. Try again.'),
        });
    };

    return (
        <form onSubmit={submit}>
            <Card>
                <CardHeader>
                    <CardTitle>Reply</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <Textarea
                        rows={4}
                        value={data.message}
                        onChange={(e) => {
                            setData('message', e.target.value);
                        }}
                    />
                    <Button type="submit" loading={processing} disabled={data.message.trim().length < 2}>
                        <Send className="size-4" /> Send reply
                    </Button>
                </CardContent>
            </Card>
        </form>
    );
}

export default function SupportDetail({ ticket }: Props): ReactElement {
    return (
        <>
            <Head title={`Ticket #${String(ticket.id)}`} />
            <Shell
                breadcrumbs={[{ label: 'Support', href: '/dashboard/v2/support' }, { label: `#${String(ticket.id)}` }]}
                title={ticket.subject}
                actions={<TicketActions ticket={ticket} />}
            >
                <div className="space-y-3">
                    <Thread ticket={ticket} />
                    {isSettled(ticket.status) ? null : <ReplyForm ticketId={ticket.id} />}
                </div>
            </Shell>
        </>
    );
}
