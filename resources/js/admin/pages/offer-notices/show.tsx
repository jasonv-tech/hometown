import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, Check, Link2, Send, Tag, Users } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardContent, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge, type BadgeProps } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { cn } from '@/admin/lib/cn';
import { DeviceToggle, EmailFrame, type Device } from '@/admin/features/offer-notices/EmailPreview';

/**
 * The three emails pros without a plan get before the free period ends:
 * when each goes out, who gets it, and the email itself in a frame, as a pro
 * will read it on a computer or a phone.
 */

type Stage = '14d' | '3d' | '0d';
type Status = 'scheduled' | 'sent' | 'paused' | 'unscheduled' | 'missed';

interface Email {
    stage: Stage;
    label: string;
    subject: string;
    preheader: string;
    goes_out: string | null;
    goes_out_short: string | null;
    status: Status;
    sent_count: number;
    sent_on: string | null;
    /** Pros who would get it if it went out today. */
    waiting: number;
}

interface Props {
    stage: Stage;
    emails: Email[];
    ends_on: string | null;
    price: string | null;
    from: string;
    to: string;
    plan_url: string;
}

const STATUS: Record<Status, { label: string; tone: BadgeProps['tone'] }> = {
    scheduled: { label: 'Scheduled', tone: 'info' },
    sent: { label: 'Sent', tone: 'success' },
    paused: { label: 'Paused', tone: 'warning' },
    unscheduled: { label: 'Not scheduled', tone: 'neutral' },
    missed: { label: 'Not sent', tone: 'neutral' },
};

const pros = (n: number) => `${n.toLocaleString()} ${n === 1 ? 'pro' : 'pros'}`;

function EmailTabs({ emails, current }: { emails: Email[]; current: Stage }) {
    return (
        <nav aria-label="Emails" className="mb-6 grid grid-cols-3 gap-2 sm:gap-3">
            {emails.map((email, i) => {
                const active = email.stage === current;
                const status = STATUS[email.status];
                return (
                    <Link
                        key={email.stage}
                        href={`/dashboard/v2/offer-notices/${email.stage}`}
                        preserveState
                        preserveScroll
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex min-w-0 flex-col gap-1 rounded-[var(--v2-radius-lg)] border px-3 py-2.5 text-left transition-colors focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] focus-visible:outline-none sm:px-4 sm:py-3',
                            active
                                ? 'border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))]'
                                : 'border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] hover:border-[hsl(var(--v2-border-strong))]',
                        )}
                    >
                        <span className="flex items-center justify-between gap-2">
                            <span
                                className={cn(
                                    'text-xs font-medium tabular-nums',
                                    active ? 'text-[hsl(var(--v2-fg))]' : 'text-[hsl(var(--v2-fg-muted))]',
                                )}
                            >
                                <span className="hidden sm:inline">
                                    {i + 1} of 3{email.goes_out_short ? ' · ' : ''}
                                </span>
                                {email.goes_out_short ?? <span className="sm:hidden">{i + 1} of 3</span>}
                            </span>
                            <Badge tone={status.tone} className="hidden sm:inline-flex">
                                {status.label}
                            </Badge>
                        </span>
                        <span className="text-sm font-semibold text-[hsl(var(--v2-fg))]">{email.label}</span>
                        <span className="hidden truncate text-xs text-[hsl(var(--v2-fg-muted))] sm:block">
                            {email.subject}
                        </span>
                    </Link>
                );
            })}
        </nav>
    );
}

function Detail({ icon: Icon, label, children }: { icon: typeof Users; label: string; children: React.ReactNode }) {
    return (
        <div className="flex gap-3">
            <Icon className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-fg-subtle))]" aria-hidden />
            <div className="min-w-0 text-sm">
                <p className="font-medium text-[hsl(var(--v2-fg))]">{label}</p>
                <div className="mt-0.5 space-y-1 text-[hsl(var(--v2-fg-muted))]">{children}</div>
            </div>
        </div>
    );
}

function Details({ email, price, planUrl }: { email: Email; price: string | null; planUrl: string }) {
    const status = STATUS[email.status];
    return (
        <Card>
            <CardHeader className="flex-row items-center justify-between gap-3 space-y-0">
                <CardTitle>{email.label}</CardTitle>
                <Badge tone={status.tone}>{status.label}</Badge>
            </CardHeader>
            <CardContent className="space-y-5">
                <Detail icon={CalendarClock} label={email.status === 'sent' ? 'Went out' : 'Goes out'}>
                    {email.status === 'sent' ? (
                        <p>{email.sent_on}</p>
                    ) : email.goes_out ? (
                        <p>{email.goes_out}</p>
                    ) : (
                        <p>Not scheduled. No end date is set for the free period.</p>
                    )}
                    {email.status === 'paused' ? <p>Sending is turned off on the server.</p> : null}
                    {email.status === 'missed' ? <p>Its day has passed and it did not go out.</p> : null}
                </Detail>

                <Detail icon={Users} label="Goes to">
                    {email.status === 'sent' ? (
                        <>
                            <p>{pros(email.sent_count)} got it.</p>
                            {email.waiting > 0 ? <p>{pros(email.waiting)} without it yet.</p> : null}
                        </>
                    ) : (
                        <p>
                            {email.status === 'unscheduled'
                                ? 'Nobody while there is no end date.'
                                : `${pros(email.waiting)} if it went out today.`}
                        </p>
                    )}
                    <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">
                        Pros who don&rsquo;t pay in the app and weren&rsquo;t kept free. Addresses that bounced are
                        skipped.
                    </p>
                </Detail>

                <Detail icon={Tag} label="Price in the email">
                    {price ? (
                        <p>{price}</p>
                    ) : (
                        <p className="text-[hsl(var(--v2-warning-fg))]">
                            Not set. Nothing goes out until it is, because the email would say &ldquo;TBD&rdquo;. Your
                            developer sets it on the server.
                        </p>
                    )}
                </Detail>

                <Detail icon={Link2} label="Button">
                    <p>
                        &ldquo;See what changes&rdquo; opens{' '}
                        <a
                            href={planUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="font-medium text-[hsl(var(--v2-fg))] underline-offset-4 hover:underline"
                        >
                            {planUrl.replace(/^https?:\/\//, '')}
                        </a>
                    </p>
                </Detail>
            </CardContent>
        </Card>
    );
}

export default function OfferNoticesShow(props: Props): ReactElement | null {
    const email = props.emails.find((e) => e.stage === props.stage) ?? props.emails[0];
    return email ? <Notice {...props} email={email} /> : null;
}

function Notice({ email, emails, ends_on, price, from, to, plan_url }: Props & { email: Email }): ReactElement {
    const [device, setDevice] = React.useState<Device>('desktop');
    const [sending, setSending] = React.useState(false);
    const [sentTo, setSentTo] = React.useState<Stage | null>(null);

    const sendSample = () => {
        router.post(
            `/dashboard/v2/offer-notices/${email.stage}/sample`,
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    setSending(true);
                },
                onFinish: () => {
                    setSending(false);
                },
                onSuccess: () => {
                    setSentTo(email.stage);
                    toast.success(`Sample sent to ${to}`);
                },
                onError: (errors) => {
                    toast.error(errors['sample'] ?? 'The sample could not be sent.');
                },
            },
        );
    };

    return (
        <>
            <Head title="Free period emails" />
            <Shell
                breadcrumbs={[{ label: 'Free period emails' }]}
                title="Free period emails"
                subtitle={
                    ends_on
                        ? `What pros without a plan get before the free period ends on ${ends_on}. They go out on their own.`
                        : 'No end date is set for the free period, so none of these is scheduled. The preview uses December 1.'
                }
                actions={
                    <Button variant="outline" size="sm" onClick={sendSample} loading={sending} disabled={!ends_on}>
                        {sentTo === email.stage ? <Check className="size-3.5" /> : <Send className="size-3.5" />}
                        {sentTo === email.stage ? 'Sample sent' : 'Send me a sample'}
                    </Button>
                }
                contain="wide"
            >
                <EmailTabs emails={emails} current={email.stage} />

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <Card className="overflow-hidden">
                        <div className="flex flex-col gap-3 border-b border-[hsl(var(--v2-border))] p-5 sm:flex-row sm:items-start sm:justify-between">
                            <div className="min-w-0 space-y-1">
                                <h2 className="text-lg font-semibold tracking-tight text-[hsl(var(--v2-fg))]">
                                    {email.subject}
                                </h2>
                                <p className="text-sm text-[hsl(var(--v2-fg-muted))]">{email.preheader}</p>
                                <dl className="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 pt-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                                    <dt>From</dt>
                                    <dd className="truncate text-[hsl(var(--v2-fg))]">{from}</dd>
                                    <dt>To</dt>
                                    <dd className="text-[hsl(var(--v2-fg))]">
                                        Each pro, with their own name. Here it&rsquo;s written to you.
                                    </dd>
                                </dl>
                            </div>
                            <DeviceToggle value={device} onChange={setDevice} />
                        </div>
                        <EmailFrame key={email.stage} stage={email.stage} device={device} />
                    </Card>

                    <div className="space-y-4">
                        <Details email={email} price={price} planUrl={plan_url} />
                        <p className="px-1 text-xs text-[hsl(var(--v2-fg-subtle))]">
                            &ldquo;Send me a sample&rdquo; emails this one to {to}, with the day it goes out at the
                            start of the subject.
                        </p>
                    </div>
                </div>
            </Shell>
        </>
    );
}
