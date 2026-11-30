export interface Stats {
    appointments_today: number;
    /** Booked, its hour gone and never closed: the pros' "To close". */
    jobs_past_due: number;
    pending_contractors: number;
    /** Of those, the ones with a complete profile and an ID in: the queue's "Ready". */
    pending_contractors_ready: number;
    /** Waiting for the team's answer or being worked on: everything not resolved yet. */
    open_tickets: number;
    paying_workforce: number;
    paying_pro: number;
    revenue_mtd: number;
    revenue_last_month_so_far: number;
    total_pros: number;
    total_listings: number;
    appointments_this_week: number;
    appointments_last_week: number;
    completed_this_month: number;
    /** Finished this month with no price yet: the money leaves them out. */
    completed_unpriced_this_month: number;
    new_contractors_this_week: number;
    new_customers_this_week: number;
    added_to_pro_lists_this_week: number;
    /** Bookings made this month, and how many finished or were called off. */
    jobs_this_month: { booked: number; done: number; cancelled: number };
    /** What customers paid the pros this month, as their Payments pages count it. */
    paid_to_pros_month_cents: number;
    support_resolved_this_week: number;
    top_services: { name: string; count: number; revenue_cents: number; unpriced: number }[];
    revenue_by_day: { date: string; revenue_cents: number; completed_count: number }[];
    status_breakdown: Record<string, number | undefined>;
    contractors_by_status: { approved: number; pending: number; banned: number };
    ai_cost_today_cents: number;
    ai_cost_month_cents: number;
}

export interface RecentAppointment {
    id: number;
    customer: string;
    service: string | null;
    contractor: string | null;
    status: string | number;
    updated_at: string | null;
}

export interface RecentTicket {
    id: number;
    user: string;
    subject: string;
    priority: string;
    status: string;
    created_at: string | null;
}

export const PRIORITY_TONE: Record<
    string,
    'primary' | 'info' | 'warning' | 'success' | 'destructive' | 'neutral' | undefined
> = {
    low: 'neutral',
    medium: 'info',
    high: 'warning',
    urgent: 'destructive',
};

/** Whole dollars from cents: "$1,250". */
export function money(cents: number): string {
    return '$' + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

/** Dollars and cents from cents: "$0.42", for what the model costs. */
export function cents(value: number): string {
    return '$' + (value / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/**
 * A day as "Sep 25", as the other charts write it, read as a calendar day: new Date() would read it in UTC and show
 * the day before.
 */
export function shortDay(isoDay: string): string {
    const [, m = 1, d = 1] = isoDay.split('-').map(Number);
    return `${MONTHS[m - 1] ?? ''} ${String(d)}`;
}
