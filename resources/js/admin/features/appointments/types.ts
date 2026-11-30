export interface Appointment {
    id: number;
    status: string | number;
    scheduled_at: string | null;
    price: number | string | null;
    price_min: number | string | null;
    price_max: number | string | null;
    price_range: string | null;
    created_by_ai: boolean;
    service_title: string | null;
    is_test?: boolean;
    user: { first_name: string; last_name: string } | null;
    /** Who the job is for: the account's name, or for a job booked by text, the pro's customer record. */
    customer_name: string | null;
    /** They texted STOP to the pro's line: the team calls them. */
    texts_off?: boolean;
    listing: { title: string } | null;
    company: { id: number; name: string | null; is_admin?: boolean } | null;
    source: string | null;
}

export interface AppointmentsProps {
    appointments: {
        data: Appointment[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    filters: { q?: string; status?: string; date_from?: string; date_to?: string; include_tests?: boolean };
    counts: { today: number; week: number; completed: number; cancelled: number };
}
