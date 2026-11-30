export interface AppointmentDTO {
    id: number;
    status: string;
    scheduled_at: string | null;
    /** Its day passed where the job is and nobody closed it (Appointment::isPastDue). */
    past_due?: boolean;
    /** No street, and the visit still ahead: the page asks for it. */
    ask_for_street?: boolean;
    /** Who called it off: "Whitfield Fence & Deck cancelled your Gate repair appointment." */
    cancelled_note?: string | null;
    /** What the customer can do next, as the email ends. */
    cancelled_next?: string | null;
    /** "Book again", or "Find another pro" when the business closed its account. */
    cancelled_action?: string | null;
    /** Taken off the calendar because the visit didn't happen, whoever said so. */
    did_not_happen?: boolean;
    /** Appointment::canBeRated: done, or cancelled because the pro never closed it. */
    can_rate?: boolean;
    /** False when the customer reviewed this pro before: that review stays the public one. */
    rating_goes_public?: boolean | null;
    service_address?: string | null;
    /** "Biloxi, MS 39531" when only a ZIP is known, in place of an address. */
    service_area?: string | null;
    rated_at: string | null;
    rating: number | null;
    review: string | null;
    price: number | string | null;
    price_min: number | null;
    price_max: number | null;
    price_range: string | null;
    company?: {
        id: number;
        name: string;
        logo_url: string | null;
        primary_specialty?: string | null;
        phone?: string | null;
    } | null;
    listing?: { id: number; title: string } | null;
    service_title?: string | null;
    thread?: { id: number } | null;
    user?: { defaultAddress?: { line1: string; city: string; state: string; zipcode: string } | null } | null;
}

export interface MessageDTO {
    id: number | string;
    user_id: number | null;
    content: string;
    created_at: string;
    attachments?: { id: number; url: string; thumbnail_url?: string }[];
}

/** One through five, for the stars of a rating. */
export const STARS = [1, 2, 3, 4, 5] as const;

// Booked is the first step, however it was booked or moved; a booking called off has no step.
const STEPS: Record<string, number | undefined> = {
    pending: 1,
    scheduled: 1,
    rescheduled: 1,
    on_route: 2,
    arrived: 3,
    in_progress: 3,
    completed: 4,
    cancelled: -1,
    declined: -1,
};
export const statusStep = (s: string): number => STEPS[s] ?? 0;

const CANCELLABLE = ['pending', 'scheduled', 'rescheduled', 'on_route', 'arrived'];

export interface AppointmentFacts {
    proName: string;
    ProName: string;
    pastDue: boolean;
    canCancel: boolean;
    canReview: boolean;
    declined: boolean;
    cancelled: boolean;
    ended: boolean;
    title: string;
    bookAgainUrl: string;
}

/** What the page needs to know about a booking, worked out once. */
export function factsOf(appointment: AppointmentDTO): AppointmentFacts {
    const declined = appointment.status === 'declined';
    const cancelled = appointment.status === 'cancelled';
    const service = appointment.service_title ?? appointment.listing?.title;
    const company = appointment.company?.name;
    return {
        // Their name, or "your pro" in the middle of a sentence and "Your pro" at its start.
        proName: company ?? 'your pro',
        ProName: company ?? 'Your pro',
        // The server's rule, so the question asked here matches the reason the pro is given.
        pastDue: appointment.past_due === true,
        canCancel: CANCELLABLE.includes(appointment.status),
        canReview: appointment.can_rate === true,
        declined,
        cancelled,
        ended: declined || cancelled,
        title: service ?? 'Appointment',
        // Back to Homie with the job already named, as the declined and cancelled emails send them.
        bookAgainUrl: `/portal/chat?q=${encodeURIComponent(`I need ${service ?? 'a pro'}.`)}`,
    };
}

/** The address on the booking, or the customer's default one. */
export function addressOf(appointment: AppointmentDTO): string | null {
    if (appointment.service_address) return appointment.service_address;
    const a = appointment.user?.defaultAddress;
    return a ? [a.line1, a.city, a.state, a.zipcode].filter(Boolean).join(', ') : null;
}
