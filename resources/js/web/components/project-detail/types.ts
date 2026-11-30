import { formatAppointmentTime } from '@/lib/formatters';

export interface Project {
    id: number;
    title: string | null;
    status: string;
    past_due: boolean;
    did_not_happen?: boolean;
    can_still_close?: boolean;
    scheduled_at: string | null;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
    address: string | null;
    /** A ZIP and no street yet. */
    needs_street?: boolean;
    area?: string | null;
    details: string | null;
    customer: {
        name: string;
        email: string | null;
        phone: string | null;
        reachable?: boolean;
        has_account?: boolean;
        texts_off?: boolean;
    } | null;
    awaiting_acceptance: boolean;
    rating: number | null;
    review: string | null;
    invoice_client_id: number | null;
    thread_id: number | null;
    histories: { id: number; status: string; note: string | null; created_at: string | null }[];
}

export interface Message {
    id: number;
    text: string;
    mine: boolean;
    at: string | null;
}

export interface Invoice {
    id: number;
    number: string;
    status: string;
    total: number;
    currency: string;
    issued_at: string | null;
    due_at: string | null;
    paid_at: string | null;
}

export const NO_MESSAGES: Message[] = [];
export const NO_INVOICES: Invoice[] = [];

export const CLOSED = ['completed', 'cancelled', 'declined'];

// Where the job happens, not the clock of whatever device opens the page.
export const at = (iso: string | null): string => (iso ? formatAppointmentTime(iso) : 'Not scheduled yet');

/** With no street, the area the customer's page names. */
export const whereOf = (project: Project): string | null =>
    project.needs_street ? (project.area ?? null) : project.address;
