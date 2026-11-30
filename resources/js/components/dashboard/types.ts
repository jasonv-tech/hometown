export interface AppointmentLite {
    id: number | string;
    scheduled_at?: string;
    /** When a finished job was marked done, where the list gives it. */
    completed_at?: string | null;
    status?: string;
    price?: number | string | null;
    /** The booked service, as the pro and the customer call it. */
    title?: string | null;
    service_title?: string | null;
    user?: { first_name?: string; last_name?: string } | null;
    /** Who the job is for, as the pro knows them: a name, or the number they texted from. */
    customer?: string | null;
    /** The customer replied STOP to the pro's line: they are called about the job, not texted. */
    texts_off?: boolean;
    /** Booked for earlier today and still not marked on the way, started or done. */
    earlier_today?: boolean;
    company?: { id: number; name: string; logo_url?: string | null } | null;
    listing?: { title?: string } | null;
}

export interface CrmTaskLite {
    id: number;
    title: string;
    due_at: string;
    priority: string;
}

export interface LeadLite {
    id: number;
    first_name: string;
    last_name: string;
    service_type: string | null;
    status: string;
    score: number | null;
    created_at: string;
}

export interface ReviewLite {
    id: number;
    rating: number;
    comment?: string | null;
    user?: { first_name?: string; last_name?: string } | null;
}

export interface QuickStartItem {
    key: string;
    label: string;
    done: boolean;
    href: string;
    xp?: number;
    icon?: string;
}
