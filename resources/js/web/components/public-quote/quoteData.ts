import { formatDate } from '@/lib/formatters';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';

/** What QuoteHubController sends (PublicQuoteResource), and nothing more. */
export interface PublicQuoteData {
    token: string;
    number: string;
    state: 'open' | 'approved' | 'declined' | 'expired';
    /** The pro who owns the quote is looking at their own link. */
    preview: boolean;
    issued_at: string | null;
    valid_until: string | null;
    /** Counted in the business time zone, like the expiry itself: 0 on the last day. */
    days_left: number | null;
    approved_at: string | null;
    declined_at: string | null;
    currency: string;
    subtotal_cents: number;
    discount_cents: number;
    tax_cents: number;
    tax_rate: number | null;
    taxable_cents: number;
    total_cents: number;
    deposit_cents: number;
    terms: string | null;
    company: {
        name: string | null;
        logo_url: string | null;
        brand_color: string | null;
        phone: string | null;
        email: string | null;
        website: string | null;
    };
    customer: { name: string | null; email: string | null };
    items: { id: number; description: string; quantity: number; unit_price_cents: number; line_total_cents: number }[];
    signature: { name: string; signed_at: string | null; image: string | null } | null;
}

export const LONG_DATE: Intl.DateTimeFormatOptions = { month: 'long', day: 'numeric', year: 'numeric' };
export const LABEL = 'text-xs font-medium uppercase tracking-wide text-muted-foreground';

export const BADGE: Record<PublicQuoteData['state'], { status: string; label: string; className?: string }> = {
    open: { status: 'sent', label: 'Needs your approval' },
    approved: { status: 'approved', label: 'Approved' },
    declined: { status: 'declined', label: 'Declined' },
    expired: {
        status: 'expired',
        label: 'Expired',
        className:
            'border-border bg-muted text-orange-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200',
    },
};

export function money(cents: number, currency: string): string {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(cents / 100);
}

export function quantity(value: number): string {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(value);
}

/** 0.0825 is stored for 8.25%. */
function percent(rate: number): string {
    return `${String(Number((rate * 100).toFixed(3)))}%`;
}

/**
 * "Tax (7%)" under a $1,000 subtotal reads as $70 when only $300 of it is taxable:
 * the base is named whenever it is not the whole subtotal.
 */
export function taxLabel(rate: number | null, taxableCents: number, subtotalCents: number, currency: string): string {
    if (!rate) return 'Tax';
    return taxableCents === subtotalCents
        ? `Tax (${percent(rate)})`
        : `Tax (${percent(rate)} of ${money(taxableCents, currency)})`;
}

export function dateAndTime(iso: string | null): string {
    if (!iso) return '';
    const time = new Date(iso).toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    });
    return `${formatDate(iso, LONG_DATE)} at ${time}`;
}

export const NOT_SENT = 'Your response didn’t go through. Try again in a few minutes.';

/** What to tell the customer when the server turned the answer down for a reason of its own. */
function failureOf(status: number): string {
    if (status === 419) return 'This page has been open for a while. Reload it and try again.';
    if (status === 429) return 'Too many attempts. Wait a minute and try again.';
    return NOT_SENT;
}

/**
 * The quote after the customer's answer. A refusal (422) carries the quote as it stands, so a second tab shows what
 * the first one answered.
 */
export async function answer(
    url: string,
    body: Record<string, unknown>,
): Promise<{ quote: PublicQuoteData | null; refusal?: string }> {
    let res: Response;
    try {
        res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });
    } catch {
        throw new Error('Your response didn’t go through. Check your internet connection and try again.');
    }
    const data = await readJsonOrNull<{ quote?: PublicQuoteData; message?: string }>(res);
    if (res.ok && data?.quote) return { quote: data.quote };
    // Only a refusal carries a message meant for the customer; a 500 says "Server Error".
    if (res.status === 422 && data?.message) return { quote: data.quote ?? null, refusal: data.message };
    throw new Error(failureOf(res.status));
}
