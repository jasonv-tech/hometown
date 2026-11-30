import type { ReactElement } from 'react';
import { Calendar, DollarSign, Receipt } from 'lucide-react';
import { CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { formatCurrency, formatDate, WITH_YEAR } from '@/lib/formatters';
import { Field, Row } from '@/web/components/shared/DocFacts';

export interface InvoiceDTO {
    id: number;
    number: string;
    status: string;
    currency: string;
    subtotal: number;
    tax: number;
    total: number;
    /** Left to pay on an issued invoice, after a deposit or a part paid; 0 once paid. */
    owed?: number;
    notes: string | null;
    issued_at: string | null;
    due_at: string | null;
    paid_at: string | null;
    appointment_id: number | null;
    client?: { first_name: string; last_name: string; email: string; phone: string | null };
    company: {
        id: number;
        name: string;
        logo_url: string | null;
        brand_color: string | null;
        business_email?: string | null;
        business_phone?: string | null;
    } | null;
    items?: { id: number; description: string; quantity: number; unit_price: number; amount: number }[];
    service_title?: string | null;
}

/** Paid: when. Otherwise: when it is due. */
function secondDate(invoice: InvoiceDTO): string {
    if (invoice.status === 'paid')
        return invoice.paid_at ? formatDate(invoice.paid_at, WITH_YEAR) : 'Date not recorded';
    return invoice.due_at ? formatDate(invoice.due_at, WITH_YEAR) : 'No due date';
}

/** Part of it paid already: what is left, as the pro reads it; null when nothing is paid or it is settled. */
function owedOf(invoice: InvoiceDTO): number | null {
    return invoice.status === 'issued' && invoice.owed != null && invoice.owed < invoice.total ? invoice.owed : null;
}

export function InvoiceHeader({ invoice }: { invoice: InvoiceDTO }): ReactElement {
    return (
        <CardHeader className="px-6">
            <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div className="flex items-center gap-3">
                    <CompanyBadge
                        name={invoice.company?.name ?? 'Contractor'}
                        logoUrl={invoice.company?.logo_url}
                        size="lg"
                    />
                    <div>
                        <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">From</p>
                        <CardTitle className="text-base">{invoice.company?.name ?? 'Contractor'}</CardTitle>
                        {invoice.company?.business_email ? (
                            <p className="text-xs text-muted-foreground">{invoice.company.business_email}</p>
                        ) : null}
                    </div>
                </div>
                <div className="text-right">
                    <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">Invoice</p>
                    <p className="text-xl font-semibold text-foreground">{invoice.number}</p>
                    <div className="mt-1">
                        <StatusBadge status={invoice.status} />
                    </div>
                </div>
            </div>
        </CardHeader>
    );
}

export function InvoiceFacts({ invoice }: { invoice: InvoiceDTO }): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 text-sm md:grid-cols-3">
            <Field
                label="Issued"
                value={invoice.issued_at ? formatDate(invoice.issued_at, WITH_YEAR) : 'Not issued yet'}
                icon={Calendar}
            />
            <Field
                label={invoice.status === 'paid' ? 'Paid on' : 'Due'}
                value={secondDate(invoice)}
                icon={invoice.status === 'paid' ? DollarSign : Calendar}
            />
            {invoice.service_title ? <Field label="Service" value={invoice.service_title} icon={Receipt} /> : null}
        </div>
    );
}

export function InvoiceItems({ invoice }: { invoice: InvoiceDTO }): ReactElement {
    return (
        <div className="overflow-hidden rounded-lg border border-border">
            <table className="w-full text-sm">
                <thead>
                    <tr className="bg-muted/50 text-xs tracking-wider text-muted-foreground uppercase">
                        <th className="px-6 py-3 text-left font-medium">Description</th>
                        <th className="px-6 py-3 text-right font-medium">Qty</th>
                        <th className="px-6 py-3 text-right font-medium">Unit</th>
                        <th className="px-6 py-3 text-right font-medium">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    {(invoice.items ?? []).map((i) => (
                        <tr key={i.id} className="border-t border-border transition-colors hover:bg-muted/50">
                            <td className="px-6 py-4">{i.description}</td>
                            <td className="px-6 py-4 text-right">{i.quantity}</td>
                            <td className="px-6 py-4 text-right">{formatCurrency(i.unit_price)}</td>
                            <td className="px-6 py-4 text-right font-medium">{formatCurrency(i.amount)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function InvoiceTotals({ invoice }: { invoice: InvoiceDTO }): ReactElement {
    const owed = owedOf(invoice);
    return (
        <div className="ml-auto max-w-xs overflow-hidden rounded-lg border border-border bg-muted/30">
            <div className="space-y-2 p-4 text-sm">
                <Row label="Subtotal" value={formatCurrency(invoice.subtotal)} />
                {invoice.tax > 0 ? <Row label="Tax" value={formatCurrency(invoice.tax)} /> : null}
            </div>
            <div className="flex items-center justify-between border-t border-border bg-card px-4 py-3">
                <span className="text-sm font-semibold text-foreground">Total</span>
                <span
                    className="text-lg font-semibold"
                    style={{ color: invoice.company?.brand_color ?? 'var(--primary)' }}
                >
                    {formatCurrency(invoice.total)} {invoice.currency}
                </span>
            </div>
            {owed !== null ? (
                <div className="space-y-2 border-t border-border p-4 text-sm">
                    <Row label="Paid so far" value={formatCurrency(invoice.total - owed)} />
                    <div className="flex items-center justify-between">
                        <span className="font-semibold text-foreground">Left to pay</span>
                        <span className="font-semibold text-foreground tabular-nums">{formatCurrency(owed)}</span>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
