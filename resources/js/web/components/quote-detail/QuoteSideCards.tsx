import type { ReactElement } from 'react';
import { Check, CheckCircle2, Clock, DollarSign, Mail, Phone, Receipt, User as UserIcon, XCircle } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { customerName, formatPhone } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import {
    fmtCents,
    fmtDate,
    fmtRelative,
    type Activity,
    type Customer,
    type PaymentSummary,
    type Quote,
} from './quoteDetail';

const initialsOf = (c: Customer | null | undefined): string =>
    [c?.first_name?.[0], c?.last_name?.[0]].filter(Boolean).join('').toUpperCase() || 'C';

export function CustomerCard({ quote }: { quote: Quote }): ReactElement {
    const customerLabel = customerName(quote.customer);
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base font-semibold">
                    <UserIcon className="h-4 w-4" />
                    Customer
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <div className="flex items-center gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-full bg-muted text-sm font-bold text-foreground">
                        {initialsOf(quote.customer)}
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-foreground">
                            {customerLabel ?? 'No customer'}
                        </p>
                        {quote.customer ? (
                            <a
                                href={`/portal/contractor/customers/${String(quote.customer.id)}`}
                                className="block truncate text-xs font-medium text-foreground hover:underline"
                            >
                                View profile →
                            </a>
                        ) : null}
                    </div>
                </div>
                {quote.customer?.email ? (
                    // A link, not a box: bordered, it read as a field to type in.
                    <a
                        href={`mailto:${quote.customer.email}`}
                        className="flex min-h-9 items-center gap-2 text-sm text-foreground underline-offset-4 hover:underline"
                    >
                        <Mail className="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        <span className="truncate">{quote.customer.email}</span>
                    </a>
                ) : null}
                {quote.customer?.phone_e164 ? (
                    <a
                        href={`tel:${quote.customer.phone_e164}`}
                        className="flex min-h-9 items-center gap-2 text-sm text-foreground underline-offset-4 hover:underline"
                    >
                        <Phone className="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                        <span className="truncate tabular-nums">{formatPhone(quote.customer.phone_e164)}</span>
                    </a>
                ) : null}
            </CardContent>
        </Card>
    );
}

/** A quote the customer opened or answered was sent, whatever the send date says. */
function wasSent(quote: Quote): boolean {
    return (
        Boolean(quote.sent_at || quote.first_viewed_at || quote.approved_at || quote.declined_at) ||
        ['sent', 'viewed', 'approved', 'declined', 'converted'].includes(quote.status)
    );
}

const STEP_ICONS = { default: Check, success: CheckCircle2, danger: XCircle, info: Receipt };

function stepDate(done: boolean, date: string | null): string {
    if (!done) return 'Not yet';
    return date ? fmtDate(date) : 'Date not recorded';
}

function TimelineStep({
    label,
    date,
    done,
    tone = 'default',
}: {
    label: string;
    date: string | null;
    done: boolean;
    tone?: 'default' | 'success' | 'danger' | 'info';
}): ReactElement {
    const toneClasses = {
        default: 'bg-primary text-primary-foreground',
        success: 'bg-success text-white',
        danger: 'bg-destructive text-white',
        info: 'bg-info text-white',
    };
    const IconComp = STEP_ICONS[tone];
    return (
        <div className="flex items-center gap-3">
            <div
                className={cn(
                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                    done ? toneClasses[tone] : 'bg-muted text-muted-foreground',
                )}
            >
                {done ? <IconComp className="h-3.5 w-3.5" /> : <Clock className="h-3.5 w-3.5" />}
            </div>
            <div className="min-w-0 flex-1">
                <p className={cn('text-sm font-medium', done ? 'text-foreground' : 'text-muted-foreground')}>{label}</p>
                <p className="text-xs text-muted-foreground">{stepDate(done, date)}</p>
            </div>
        </div>
    );
}

export function TimelineCard({ quote }: { quote: Quote }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Timeline</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <TimelineStep label="Created" date={quote.created_at} done />
                <TimelineStep
                    label="Sent"
                    date={quote.sent_at}
                    // A quote the customer opened or answered was sent, whatever the send date says.
                    done={wasSent(quote)}
                />
                <TimelineStep label="Viewed by customer" date={quote.first_viewed_at} done={!!quote.first_viewed_at} />
                {quote.declined_at ? (
                    <TimelineStep label="Declined" date={quote.declined_at} done tone="danger" />
                ) : (
                    <TimelineStep label="Approved" date={quote.approved_at} done={!!quote.approved_at} tone="success" />
                )}
                {quote.converted_at ? (
                    <TimelineStep label="Converted to invoice" date={quote.converted_at} done tone="info" />
                ) : null}
            </CardContent>
        </Card>
    );
}

export function PaymentCard({ pay }: { pay: PaymentSummary }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base font-semibold">
                    <DollarSign className="h-4 w-4" />
                    Payment status
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-2">
                <div className="flex items-center justify-between text-sm">
                    <span className="text-muted-foreground">Invoice total</span>
                    <span className="font-semibold tabular-nums">{fmtCents(pay.totalCents)}</span>
                </div>
                <div className="flex items-center justify-between text-sm">
                    <span className="text-muted-foreground">Paid</span>
                    <span
                        className={cn(
                            'font-semibold tabular-nums',
                            pay.paidCents > 0 ? 'text-success-ink' : 'text-foreground',
                        )}
                    >
                        {fmtCents(pay.paidCents)}
                    </span>
                </div>
                <div className="flex items-center justify-between border-t border-border pt-2 text-sm">
                    <span className="font-semibold text-foreground">Balance</span>
                    <span
                        className={cn(
                            'font-bold tabular-nums',
                            pay.totalCents - pay.paidCents > 0 ? 'text-danger-ink' : 'text-success-ink',
                        )}
                    >
                        {fmtCents(pay.totalCents - pay.paidCents)}
                    </span>
                </div>
            </CardContent>
        </Card>
    );
}

export function ActivityCard({ activities }: { activities: Activity[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Activity</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {activities.slice(0, 8).map((a) => (
                    <div key={a.id} className="flex items-start gap-2 text-xs">
                        <div className="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" />
                        <div className="min-w-0 flex-1">
                            <p className="text-foreground">{a.summary}</p>
                            <p className="text-[11px] text-muted-foreground">{fmtRelative(a.occurred_at)}</p>
                        </div>
                    </div>
                ))}
            </CardContent>
        </Card>
    );
}
