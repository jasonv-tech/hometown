import { formatDate as businessDate } from '@/lib/formatters';

export interface Customer {
    id: number;
    first_name: string | null;
    last_name: string | null;
    full_name?: string;
    email: string | null;
    phone_e164: string | null;
}

interface QuoteItem {
    id: number;
    description: string;
    quantity: number | string;
    unit_price_cents: number;
    line_total_cents: number;
    taxable: boolean;
}

interface InvoicePayment {
    id: number;
    amount_cents: number;
    status: string;
    provider: string | null;
    processed_at: string | null;
}

export interface Invoice {
    id: number;
    number: string;
    status: string;
    total: number | string;
    paid_at: string | null;
    due_at: string | null;
    payments?: InvoicePayment[];
}

export interface Activity {
    id: number;
    kind: string;
    summary: string;
    occurred_at: string;
}

export interface Quote {
    id: number;
    number: string;
    status: string;
    currency: string;
    subtotal_cents: number;
    discount_cents: number;
    tax_cents: number;
    total_cents: number;
    deposit_cents: number;
    tax_rate: number | string;
    valid_until: string | null;
    terms: string | null;
    internal_notes: string | null;
    sent_at: string | null;
    first_viewed_at: string | null;
    approved_at: string | null;
    declined_at: string | null;
    converted_at: string | null;
    expired_at: string | null;
    approval_token: string | null;
    created_at: string;
    customer?: Customer | null;
    items?: QuoteItem[];
    invoice?: Invoice | null;
    activities?: Activity[];
}

export function fmtCents(cents: number | null | undefined): string {
    if (cents == null) return '$0.00';
    return '$' + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/** The rate with its base when only some lines are taxable, as the customer's page shows it. */
export function taxLabel(quote: Quote): string {
    const rate = `${String(Number((Number(quote.tax_rate) * 100).toFixed(3)))}%`;
    const taxable = (quote.items ?? [])
        .filter((item) => item.taxable)
        .reduce((sum, item) => sum + item.line_total_cents, 0);
    return taxable === quote.subtotal_cents ? `Tax (${rate})` : `Tax (${rate} of ${fmtCents(taxable)})`;
}

export function fmtDate(date: string | null, opts?: Intl.DateTimeFormatOptions): string {
    return date ? businessDate(date, opts) : '—';
}

export function fmtRelative(date: string | null): string {
    if (!date) return '';
    const diff = Date.now() - new Date(date).getTime();
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    if (days === 0) return 'today';
    if (days === 1) return 'yesterday';
    if (days < 7) return `${String(days)} days ago`;
    if (days < 30) return `${String(Math.floor(days / 7))} weeks ago`;
    return `${String(Math.floor(days / 30))} months ago`;
}

export interface PaymentSummary {
    invoice: Invoice;
    paid: boolean;
    paidCents: number;
    totalCents: number;
    partial: boolean;
}

/** Where the quote's invoice stands, from its status and the payments that went through. */
export function paymentOf(invoice: Invoice): PaymentSummary {
    const paid = invoice.status === 'paid' || Boolean(invoice.paid_at);
    const paidCents = (invoice.payments ?? []).reduce((s, p) => (p.status === 'succeeded' ? s + p.amount_cents : s), 0);
    const totalCents = Math.round(Number(invoice.total) * 100);
    return { invoice, paid, paidCents, totalCents, partial: !paid && paidCents > 0 && paidCents < totalCents };
}
