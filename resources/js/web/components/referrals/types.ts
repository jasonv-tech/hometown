export interface Party {
    id: number;
    first_name?: string;
    last_name?: string;
}
export interface Appt {
    id: number;
    title: string;
    scheduled_at?: string;
}
export interface Referral {
    id: number;
    status: 'open' | 'claimed' | 'expired' | 'cancelled';
    reason?: string | null;
    commission_bps?: number;
    expires_at?: string;
    claimed_at?: string;
    created_at?: string;
    appointment?: { id: number; scheduled_at?: string; listing_title?: string } | null;
    from?: Party | null;
    to?: Party | null;
}
export interface Stats {
    passed_count: number;
    claimed_count: number;
    open_count: number;
}
export interface Settlement {
    id: number;
    owe: boolean;
    amount_cents: number;
    currency: string;
    status: string;
    due_at: string;
    settled_at: string | null;
}

export interface Connection {
    id: number;
    name: string;
    email: string;
}

export interface PassForm {
    appointment_id: string;
    to_user_id: string;
    reason: string;
    commission_bps: number;
    expires_in_hours: number;
}
