import type { AccentColor } from '@/components/shared/KpiStatCard';
import { formatDate as businessDate, WITH_YEAR } from '@/lib/formatters';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { XpResponse } from '@/hooks/useXpToast';

interface InvoiceItem {
    id: number;
    description: string;
    quantity: number;
    unit_price: number;
    amount: number;
}
export interface Invoice {
    id: number;
    number: string;
    status: 'draft' | 'issued' | 'paid' | 'void';
    currency: string;
    subtotal: number;
    tax: number;
    total: number;
    notes?: string | null;
    issued_at?: string;
    due_at?: string;
    paid_at?: string;
    items: InvoiceItem[];
    client?: { id: number; first_name?: string; last_name?: string; email?: string; phone?: string | null } | null;
}
export const currency = (n: number, c = 'USD'): string => n.toLocaleString('en-US', { style: 'currency', currency: c });

// An invoice is read long after this year ends: its dates keep the year.
export const formatDate = (iso?: string): string => (iso ? businessDate(iso, WITH_YEAR) : '—');

export const statusAccentColor = (status: string): AccentColor => {
    switch (status) {
        case 'paid':
            return 'emerald';
        case 'issued':
            return 'blue';
        case 'draft':
            return 'amber';
        case 'void':
            return 'rose';
        default:
            return 'indigo';
    }
};

export const statusBorderColor = (status: string): string => {
    switch (status) {
        case 'paid':
            return 'border-l-success';
        case 'issued':
            return 'border-l-info';
        case 'draft':
            return 'border-l-warning';
        case 'void':
            return 'border-l-destructive';
        default:
            return 'border-l-primary';
    }
};

export type ActionResult = { ok: true; invoice: Partial<Invoice>; xp: XpResponse } | { ok: false; message: string };

/** Marks paid or voids; the changed invoice, or what went wrong said beside the button. */
export async function invoiceAction(path: string): Promise<ActionResult> {
    const res = await fetch(path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
    });
    const data = await readJsonOrNull<XpResponse & { success?: boolean; invoice?: Partial<Invoice>; message?: string }>(
        res,
    );
    if (!res.ok || !data?.success || !data.invoice) {
        // Said beside the button, not silent: the invoice would look unpaid with no reason given.
        return { ok: false, message: data?.message || 'We couldn’t save it. Refresh the page and try again.' };
    }
    return { ok: true, invoice: data.invoice, xp: data };
}
