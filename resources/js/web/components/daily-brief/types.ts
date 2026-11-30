/** As PortalController::dailyBriefing sends them. */
export interface Stats {
    /** On today's schedule where the business is. */
    scheduled?: number;
    /** On the way, arrived or in progress. */
    in_progress?: number;
    completed_today?: number;
    avg_rating?: number | null;
}
export interface Appt {
    id: number;
    scheduled_at: string | null;
    status: string;
    /** What was booked: the service Homie wrote down, or the listing's name. */
    title: string;
    customer: string | null;
    /** Booked for earlier today and still not marked on the way, started or done. */
    earlier_today?: boolean;
    /** The customer replied STOP to the pro's line: call them about it. */
    texts_off?: boolean;
}
/** A visit whose hour passed with the job still open. */
export interface ToClose {
    id: number;
    scheduled_at: string | null;
    status: string;
    past_due: boolean;
    earlier_today?: boolean;
    title: string;
    customer: { name: string; reachable?: boolean; has_account?: boolean; texts_off?: boolean } | null;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
}
/** As PortalController::dailyBriefing sends them. */
export interface Quest {
    id: number | string;
    title?: string;
    xp_reward?: number;
    progress?: number;
}
