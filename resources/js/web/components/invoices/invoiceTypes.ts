import { formatDate as businessDate } from '@/lib/formatters';

export interface Invoice {
    id: number;
    number: string;
    status: 'draft' | 'issued' | 'paid' | 'void';
    currency: string;
    total: number;
    subtotal: number;
    issued_at?: string;
    due_at?: string;
    paid_at?: string;
    client?: { id: number; first_name?: string; last_name?: string; email?: string } | null;
}

export interface Summary {
    total_draft: number;
    total_issued: number;
    total_paid: number;
    outstanding: number;
    collected_this_month: number;
}

export interface ClientLite {
    id: number;
    name: string;
    email: string;
}

export interface LineItem {
    /** Only for the list's key: lines come and go, so their place is not who they are. */
    key: number;
    description: string;
    quantity: number;
    unit_price: number;
}

export const formatDate = (iso?: string): string => (iso ? businessDate(iso) : '—');

export function clientLabel(inv: Invoice): string {
    if (!inv.client) return '—';
    const name = `${inv.client.first_name ?? ''} ${inv.client.last_name ?? ''}`.trim();
    return name || inv.client.email || '—';
}
