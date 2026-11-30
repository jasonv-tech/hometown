import type { ReactElement } from 'react';
import { useState } from 'react';
import { Check, CheckCircle2, Clock, Copy, CreditCard, ExternalLink } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { cn } from '@/lib/utils';
import { fmtCents, fmtDate, taxLabel, type PaymentSummary, type Quote } from './quoteDetail';

function headlineOf(pay: PaymentSummary): string {
    if (pay.paid) return `Paid · Invoice ${pay.invoice.number}`;
    if (pay.partial) return `Partially paid · ${fmtCents(pay.paidCents)} of ${fmtCents(pay.totalCents)}`;
    return `Invoice issued · ${pay.invoice.number}`;
}

function dueLineOf(pay: PaymentSummary): string {
    if (pay.paid && pay.invoice.paid_at) return `Paid on ${fmtDate(pay.invoice.paid_at)}`;
    return pay.invoice.due_at ? `Due ${fmtDate(pay.invoice.due_at)}` : 'Awaiting payment';
}

/** The invoice the quote became, and where its payment stands. */
export function InvoiceBanner({ pay }: { pay: PaymentSummary }): ReactElement {
    const { invoice, paid } = pay;
    return (
        <a
            href={`/portal/contractor/invoices/${String(invoice.id)}`}
            className={cn(
                'group flex items-center justify-between gap-3 rounded-xl border-2 p-3 shadow-sm transition-all hover:shadow-md sm:gap-4 sm:p-5',
                paid ? 'border-success/30 bg-success/10' : 'border-border bg-muted',
            )}
        >
            <div className="flex min-w-0 items-center gap-3 sm:gap-4">
                <div
                    className={cn(
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:h-12 sm:w-12',
                        paid ? 'bg-success/15 text-success-ink' : 'bg-muted text-warning-ink',
                    )}
                >
                    {paid ? (
                        <CheckCircle2 className="h-5 w-5 sm:h-6 sm:w-6" />
                    ) : (
                        <CreditCard className="h-5 w-5 sm:h-6 sm:w-6" />
                    )}
                </div>
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-foreground sm:text-base">{headlineOf(pay)}</p>
                    <p className="truncate text-xs text-muted-foreground sm:text-sm">{dueLineOf(pay)}</p>
                </div>
            </div>
            <ExternalLink className="h-4 w-4 shrink-0 text-muted-foreground transition-transform" />
        </a>
    );
}

/** The total, the deposit when there is one, and the state: the number is the page title already. */
export function SummaryCard({ quote }: { quote: Quote }): ReactElement {
    return (
        <Card className="overflow-hidden border-l-4 border-l-primary">
            <CardContent className="p-4 sm:p-6">
                {/* The number is the page title already; the card leads with the money and the state. */}
                <div className="flex items-start justify-between gap-3">
                    <div className={cn('grid flex-1 gap-3', quote.deposit_cents > 0 ? 'grid-cols-2' : 'grid-cols-1')}>
                        <div>
                            <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-xs">
                                Total
                            </p>
                            <p className="mt-1 text-2xl font-bold tracking-tight text-foreground sm:text-3xl">
                                {fmtCents(quote.total_cents)}
                            </p>
                        </div>
                        {quote.deposit_cents > 0 ? (
                            <div>
                                <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-xs">
                                    Deposit required
                                </p>
                                <p className="mt-1 text-2xl font-bold tracking-tight text-foreground sm:text-3xl">
                                    {fmtCents(quote.deposit_cents)}
                                </p>
                            </div>
                        ) : null}
                    </div>
                    <StatusBadge status={quote.status} />
                </div>

                {quote.valid_until ? (
                    <div className="mt-4 flex items-center gap-1.5 text-xs text-muted-foreground">
                        <Clock className="h-3.5 w-3.5" />
                        Valid until {fmtDate(quote.valid_until)}
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

/** The customer's page, once the quote is sent: a draft is not public. */
export function LinkCard({ publicUrl }: { publicUrl: string }): ReactElement {
    const [copied, setCopied] = useState(false);
    const copyLink = async (): Promise<void> => {
        try {
            await navigator.clipboard.writeText(publicUrl);
            setCopied(true);
            toast.success('Link copied');
            setTimeout(() => {
                setCopied(false);
            }, 2000);
        } catch {
            toast.error('We couldn’t copy the link. Try again.');
        }
    };
    return (
        <Card>
            <CardContent className="p-4 sm:p-6">
                <p className="mb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-xs">
                    Customer approval link
                </p>
                <div className="flex items-center gap-2">
                    <code className="min-w-0 flex-1 truncate rounded-md border border-border bg-muted px-3 py-2 font-mono text-xs">
                        {publicUrl}
                    </code>
                    <Button onClick={() => void copyLink()} variant="outline" size="sm" className="shrink-0 gap-1.5">
                        {copied ? <Check className="h-4 w-4 text-success-ink" /> : <Copy className="h-4 w-4" />}
                        {copied ? 'Copied' : 'Copy'}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

function Row({ label, value }: { label: string; value: string }): ReactElement {
    return (
        <div className="flex items-center justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-medium text-foreground tabular-nums">{value}</span>
        </div>
    );
}

export function ItemsCard({ quote }: { quote: Quote }): ReactElement {
    const lines = quote.items ?? [];
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">What’s included</CardTitle>
                {lines.length > 1 ? <CardDescription>{lines.length} items</CardDescription> : null}
            </CardHeader>
            <CardContent className="divide-y divide-border p-0">
                {lines.length === 0 ? (
                    <div className="flex items-start justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
                        <p className="text-sm text-foreground">The whole job, one price</p>
                        <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">
                            {fmtCents(quote.total_cents)}
                        </p>
                    </div>
                ) : (
                    lines.map((item) => (
                        <div key={item.id} className="flex items-start justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium text-foreground">{item.description}</p>
                                {Number(item.quantity) !== 1 ? (
                                    <p className="mt-0.5 text-xs text-muted-foreground tabular-nums">
                                        {Number(item.quantity).toLocaleString('en-US', {
                                            maximumFractionDigits: 2,
                                        })}{' '}
                                        × {fmtCents(item.unit_price_cents)}
                                    </p>
                                ) : null}
                            </div>
                            <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">
                                {fmtCents(item.line_total_cents)}
                            </p>
                        </div>
                    ))
                )}
            </CardContent>
            <div className="border-t border-border px-4 py-3 sm:px-6 sm:py-4">
                <div className="space-y-1.5 text-sm">
                    {(quote.discount_cents > 0 || quote.tax_cents > 0) && lines.length > 0 && (
                        <Row label="Subtotal" value={fmtCents(quote.subtotal_cents)} />
                    )}
                    {quote.discount_cents > 0 ? (
                        <Row label="Discount" value={`-${fmtCents(quote.discount_cents)}`} />
                    ) : null}
                    {quote.tax_cents > 0 ? <Row label={taxLabel(quote)} value={fmtCents(quote.tax_cents)} /> : null}
                    <div className="mt-2 flex items-center justify-between border-t border-border pt-2">
                        <span className="font-semibold text-foreground">Total</span>
                        <span className="text-base font-bold text-foreground tabular-nums">
                            {fmtCents(quote.total_cents)}
                        </span>
                    </div>
                </div>
            </div>
        </Card>
    );
}
