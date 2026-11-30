import type { ActivityEntry } from '@/types/crm';

export interface QuoteDetailDTO {
    id: number;
    number: string;
    status: 'draft' | 'sent' | 'viewed' | 'approved' | 'declined' | 'expired' | 'converted';
    status_label: string;
    status_color: string;
    /** Quote::customerState(): open, approved, declined or expired. */
    customer_state: 'open' | 'approved' | 'declined' | 'expired';
    currency: string;
    subtotal_cents: number;
    discount_cents: number;
    tax_cents: number;
    total_cents: number;
    deposit_cents: number;
    valid_until: string | null;
    terms: string | null;
    sent_at: string | null;
    approved_at: string | null;
    declined_at: string | null;
    created_at: string;
    company: {
        id: number;
        name: string;
        logo_url: string | null;
        brand_color: string | null;
        business_email?: string | null;
        business_phone?: string | null;
    } | null;
    items: {
        id: number;
        description: string;
        quantity: number;
        unit_price_cents: number;
        line_total_cents: number;
        taxable: boolean;
    }[];
    signature: { id: number; signed_at: string } | null;
    activities: ActivityEntry[];
}

export function centsToUsd(cents: number): number {
    return cents / 100;
}
