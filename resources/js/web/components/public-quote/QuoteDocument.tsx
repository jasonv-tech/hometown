import type { ReactElement } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { IconPrinter } from '@/components/icons';
import { formatDate } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { Contact } from './Banners';
import { Email } from '@/web/components/shared/ContactLinks';
import { BADGE, LABEL, LONG_DATE, money, quantity, taxLabel, type PublicQuoteData } from './quoteData';

function Row({ label, value }: { label: string; value: string }): ReactElement {
    return (
        <div className="flex items-baseline justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-foreground">{value}</dd>
        </div>
    );
}

/** In a preview the badge says who it waits for; otherwise where the quote stands. */
function badgeOf(quote: PublicQuoteData): { status: string; label: string; className?: string | undefined } {
    if (!quote.preview || quote.state !== 'open') return BADGE[quote.state];
    return {
        status: 'sent',
        label: `Waiting for ${quote.customer.name?.split(/\s+/)[0] || 'your customer'}`,
        className: undefined,
    };
}

function DocHeader({ quote }: { quote: PublicQuoteData }): ReactElement {
    const badge = badgeOf(quote);
    return (
        <header className="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
            <div className="flex min-w-0 flex-1 items-center gap-3">
                <CompanyBadge
                    name={quote.company.name ?? 'Contractor'}
                    logoUrl={quote.company.logo_url}
                    brandColor={quote.company.brand_color}
                    size="lg"
                />
                <div className="min-w-0">
                    <p className={LABEL}>From</p>
                    <p className="font-semibold break-words text-foreground">{quote.company.name}</p>
                    <Contact quote={quote} className="text-muted-foreground [&_a]:font-normal" />
                </div>
            </div>
            <div className="shrink-0 sm:text-right">
                <p className={LABEL}>Quote</p>
                <h1 className="font-display text-xl font-semibold tracking-tight whitespace-nowrap text-foreground">
                    {quote.number}
                </h1>
                <div className="mt-2 flex items-center gap-2 sm:justify-end">
                    <StatusBadge status={badge.status} label={badge.label} className={badge.className} />
                    <Button
                        variant="ghost"
                        size="sm"
                        className="-mr-2.5 h-11 gap-1.5 sm:h-8 print:hidden"
                        onClick={() => {
                            window.print();
                        }}
                    >
                        <IconPrinter className="size-4" aria-hidden />
                        Print
                    </Button>
                </div>
            </div>
        </header>
    );
}

/** The days left to approve, only while few remain and not on the last day itself. */
function DaysLeft({ quote }: { quote: PublicQuoteData }): ReactElement | null {
    const left = quote.state === 'open' ? quote.days_left : null;
    if (left === null || left < 1 || left > 3) return null;
    return (
        <dd className="text-orange-700 dark:text-amber-400">{`${String(left)} ${left === 1 ? 'day' : 'days'} left`}</dd>
    );
}

/** Who it is for, when it was sent, and how long it holds, with the days left when few remain. */
function Parties({ quote }: { quote: PublicQuoteData }): ReactElement {
    const showValidity = Boolean(quote.valid_until) && (quote.state === 'open' || quote.state === 'expired');
    return (
        <dl className="grid grid-cols-1 gap-4 border-y border-border py-6 text-sm sm:grid-cols-[2fr_1fr_1fr]">
            <div className="min-w-0">
                <dt className={LABEL}>Prepared for</dt>
                <dd className="mt-1 font-medium text-foreground">{quote.customer.name}</dd>
                {quote.customer.email ? (
                    <dd className="break-words text-muted-foreground">
                        <Email address={quote.customer.email} />
                    </dd>
                ) : null}
            </div>
            <div>
                <dt className={LABEL}>Sent on</dt>
                <dd className="mt-1 font-medium text-foreground">{formatDate(quote.issued_at, LONG_DATE)}</dd>
            </div>
            {showValidity ? (
                <div>
                    <dt className={LABEL}>Valid until</dt>
                    <dd className="mt-1 font-medium text-foreground">{formatDate(quote.valid_until, LONG_DATE)}</dd>
                    <DaysLeft quote={quote} />
                </div>
            ) : null}
        </dl>
    );
}

function Items({ quote }: { quote: PublicQuoteData }): ReactElement {
    return (
        <table className="w-full text-sm">
            <thead>
                <tr className="border-b border-border text-left">
                    <th scope="col" className={cn(LABEL, 'pb-2')}>
                        Description
                    </th>
                    <th scope="col" className={cn(LABEL, 'hidden w-16 pb-2 text-right sm:table-cell')}>
                        Qty
                    </th>
                    <th scope="col" className={cn(LABEL, 'hidden w-32 pb-2 text-right sm:table-cell')}>
                        Unit price
                    </th>
                    <th scope="col" className={cn(LABEL, 'pb-2 text-right sm:w-28')}>
                        Amount
                    </th>
                </tr>
            </thead>
            <tbody>
                {quote.items.map((item) => (
                    <tr key={item.id} className="border-b border-border/60 align-top">
                        <td className="py-3 pr-4 text-pretty text-foreground">
                            <span className="whitespace-pre-line">{item.description}</span>
                            {item.quantity !== 1 ? (
                                <span className="mt-0.5 block text-muted-foreground tabular-nums sm:hidden">
                                    {quantity(item.quantity)} × {money(item.unit_price_cents, quote.currency)}
                                </span>
                            ) : null}
                        </td>
                        <td className="hidden py-3 text-right text-foreground tabular-nums sm:table-cell">
                            {quantity(item.quantity)}
                        </td>
                        <td className="hidden py-3 text-right text-foreground tabular-nums sm:table-cell">
                            {money(item.unit_price_cents, quote.currency)}
                        </td>
                        <td className="py-3 text-right font-medium text-foreground tabular-nums">
                            {money(item.line_total_cents, quote.currency)}
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function Totals({ quote }: { quote: PublicQuoteData }): ReactElement {
    return (
        <dl className="mt-4 ml-auto w-full space-y-2 text-sm tabular-nums sm:max-w-76">
            <Row label="Subtotal" value={money(quote.subtotal_cents, quote.currency)} />
            {quote.discount_cents > 0 ? (
                <Row label="Discount" value={`−${money(quote.discount_cents, quote.currency)}`} />
            ) : null}
            {quote.tax_cents > 0 ? (
                <Row
                    label={taxLabel(quote.tax_rate, quote.taxable_cents, quote.subtotal_cents, quote.currency)}
                    value={money(quote.tax_cents, quote.currency)}
                />
            ) : null}
            <div className="flex items-baseline justify-between border-t border-border pt-3">
                <dt className="font-semibold text-foreground">Total</dt>
                <dd className="font-display text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                    {money(quote.total_cents, quote.currency)}
                </dd>
            </div>
            {quote.deposit_cents > 0 ? (
                <>
                    <Row label="Deposit" value={money(quote.deposit_cents, quote.currency)} />
                    <Row
                        label="Balance after deposit"
                        value={money(quote.total_cents - quote.deposit_cents, quote.currency)}
                    />
                </>
            ) : null}
        </dl>
    );
}

export function QuoteDocument({ quote }: { quote: PublicQuoteData }): ReactElement {
    return (
        <Card>
            <div className="h-1.5" style={{ background: quote.company.brand_color ?? 'var(--primary)' }} aria-hidden />
            <CardContent className="space-y-6 p-5 sm:p-8">
                <DocHeader quote={quote} />
                <Parties quote={quote} />
                <section aria-labelledby="quote-items">
                    <h2 id="quote-items" className="sr-only">
                        Items
                    </h2>
                    <Items quote={quote} />
                    <Totals quote={quote} />
                </section>
                {quote.terms ? (
                    <section aria-labelledby="quote-terms" className="border-t border-border pt-6">
                        <h2 id="quote-terms" className={LABEL}>
                            Terms
                        </h2>
                        <p className="mt-2 text-sm text-pretty whitespace-pre-wrap text-foreground">{quote.terms}</p>
                    </section>
                ) : null}
            </CardContent>
        </Card>
    );
}
