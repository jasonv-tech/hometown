import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { Calendar, CheckCircle } from 'lucide-react';
import { CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { formatCurrency, formatDate, formatPhone, WITH_YEAR } from '@/lib/formatters';
import { fadeIn } from '@/lib/motion';
import { Field, Row } from '@/web/components/shared/DocFacts';
import { centsToUsd, type QuoteDetailDTO } from './types';

function FromPro({ company }: { company: QuoteDetailDTO['company'] }): ReactElement {
    return (
        <div className="flex items-center gap-3">
            <CompanyBadge name={company?.name ?? 'Contractor'} logoUrl={company?.logo_url} size="lg" />
            <div>
                <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">From</p>
                <CardTitle className="text-base">{company?.name ?? 'Contractor'}</CardTitle>
                {company?.business_email ? (
                    <p className="text-xs text-muted-foreground">{company.business_email}</p>
                ) : null}
                {company?.business_phone ? (
                    <p className="text-xs text-muted-foreground">{formatPhone(company.business_phone)}</p>
                ) : null}
            </div>
        </div>
    );
}

/** Who it is from, and the quote's number and where it stands (the answer just given, once there is one). */
export function QuoteHeader({
    quote,
    answered,
}: {
    quote: QuoteDetailDTO;
    answered: 'approved' | 'declined' | null;
}): ReactElement {
    return (
        <CardHeader className="px-6">
            <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <FromPro company={quote.company} />
                <div className="text-right">
                    <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">Quote</p>
                    <p className="text-xl font-semibold text-foreground">{quote.number}</p>
                    <div className="mt-1">
                        <StatusBadge status={answered ?? quote.status} label={answered ?? quote.status_label} />
                    </div>
                </div>
            </div>
        </CardHeader>
    );
}

export function KeyDates({ quote }: { quote: QuoteDetailDTO }): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
            <Field
                label="Sent"
                value={quote.sent_at ? formatDate(quote.sent_at, WITH_YEAR) : 'Not sent yet'}
                icon={Calendar}
            />
            <Field
                label="Valid until"
                value={quote.valid_until ? formatDate(quote.valid_until, WITH_YEAR) : 'No end date'}
                icon={Calendar}
            />
            {quote.approved_at ? (
                <Field label="Approved" value={formatDate(quote.approved_at, WITH_YEAR)} icon={CheckCircle} />
            ) : null}
        </div>
    );
}

export function ItemsTable({ quote }: { quote: QuoteDetailDTO }): ReactElement {
    return (
        <div className="overflow-hidden rounded-lg border border-border">
            <table className="w-full text-sm">
                <thead>
                    <tr className="bg-muted/50 text-xs tracking-wider text-muted-foreground uppercase">
                        <th className="px-6 py-3 text-left font-medium">Description</th>
                        <th className="px-6 py-3 text-right font-medium">Qty</th>
                        <th className="px-6 py-3 text-right font-medium">Unit price</th>
                        <th className="px-6 py-3 text-right font-medium">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    {quote.items.map((item) => (
                        <tr key={item.id} className="border-t border-border transition-colors hover:bg-muted/50">
                            <td className="px-6 py-4">{item.description}</td>
                            <td className="px-6 py-4 text-right">{item.quantity}</td>
                            <td className="px-6 py-4 text-right">
                                {formatCurrency(centsToUsd(item.unit_price_cents))}
                            </td>
                            <td className="px-6 py-4 text-right font-medium">
                                {formatCurrency(centsToUsd(item.line_total_cents))}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function Totals({ quote }: { quote: QuoteDetailDTO }): ReactElement {
    return (
        <div className="ml-auto max-w-xs overflow-hidden rounded-lg border border-border bg-muted/30">
            <div className="space-y-2 p-4 text-sm">
                <Row label="Subtotal" value={formatCurrency(centsToUsd(quote.subtotal_cents))} />
                {quote.discount_cents > 0 ? (
                    <Row label="Discount" value={`-${formatCurrency(centsToUsd(quote.discount_cents))}`} />
                ) : null}
                {quote.tax_cents > 0 ? <Row label="Tax" value={formatCurrency(centsToUsd(quote.tax_cents))} /> : null}
            </div>
            <div className="flex items-center justify-between border-t border-border bg-card px-4 py-3">
                <span className="text-sm font-semibold text-foreground">Total</span>
                <span
                    className="text-lg font-semibold"
                    style={{ color: quote.company?.brand_color ?? 'var(--primary)' }}
                >
                    {formatCurrency(centsToUsd(quote.total_cents))} {quote.currency}
                </span>
            </div>
            {quote.deposit_cents > 0 ? (
                <div className="space-y-2 border-t border-border px-4 py-3 text-sm">
                    <Row label="Deposit" value={formatCurrency(centsToUsd(quote.deposit_cents))} />
                    <Row
                        label="Balance after deposit"
                        value={formatCurrency(centsToUsd(quote.total_cents - quote.deposit_cents))}
                    />
                </div>
            ) : null}
        </div>
    );
}

export function Signature({ signedAt }: { signedAt: string }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            className="rounded-lg border border-success/30 bg-success/10 p-4 text-sm shadow-sm"
        >
            <div className="flex items-center gap-2 text-success-ink">
                <CheckCircle className="h-4 w-4" />
                <span className="font-medium">Signed on {formatDate(signedAt, WITH_YEAR)}</span>
            </div>
        </motion.div>
    );
}
