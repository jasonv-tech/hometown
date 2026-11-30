import type { Quote, Slot } from './types';

/** A call saved before it was booked, as the server sends it back to resume. */
export interface CallDraft {
    id: number;
    idempotency_key?: string | null;
    phone_e164?: string | null;
    zipcode?: string | null;
    service_type?: string | null;
    description?: string | null;
    contact_name?: string | null;
    contact_email?: string | null;
    address?: {
        street?: string | null;
        city?: string | null;
        state?: string | null;
        zipcode?: string | null;
    } | null;
    selected_slot_start?: string | null;
    selected_slot_end?: string | null;
    suggested_listing_id?: number | null;
    suggested_package_id?: number | null;
    suggested_contractor_id?: number | null;
    listing?: {
        id: number;
        title: string;
        company_id: number | null;
        company_name: string;
        is_admin: boolean;
    } | null;
    package?: {
        id: number;
        price_min: number | null;
        price_max: number | null;
        time_estimate_hours: number | null;
    } | null;
}

function durationOf(draft: CallDraft): number {
    const hours = draft.package?.time_estimate_hours;
    return hours ? Math.max(30, Math.round(hours * 60)) : 60;
}

/** The slot the rep had picked, or null when the draft was saved before picking one. */
export function draftSlot(draft: CallDraft): Slot | null {
    const start = draft.selected_slot_start;
    const listingId = draft.suggested_listing_id;
    if (!start || !listingId) return null;
    const duration = durationOf(draft);
    return {
        start,
        end: draft.selected_slot_end ?? new Date(new Date(start).getTime() + duration * 60_000).toISOString(),
        company_id: draft.listing?.company_id ?? null,
        listing_id: listingId,
        package_id: draft.suggested_package_id ?? null,
        duration_minutes: duration,
    };
}

/**
 * A minimal Quote so LiveQuoteCard renders the saved suggestion, slot and price band without calling the LLM again.
 * contractors_in_zone stays 1 until a re-quote; editing an input forces a fresh count.
 */
export function draftQuote(draft: CallDraft, slot: Slot | null): Quote | null {
    const listing = draft.listing;
    if (!listing || !slot) return null;
    const low = draft.package?.price_min ?? null;
    const high = draft.package?.price_max ?? null;
    return {
        contractors_in_zone: 1,
        suggestions: [
            {
                id: listing.id,
                company_id: listing.company_id ?? 0,
                listing_id: listing.id,
                name: listing.company_name,
                avatar: null,
                distance_km: null,
                rating: null,
                price_low: low,
                price_high: high,
                next_available: slot.start,
                is_hometown_fallback: listing.is_admin,
            },
        ],
        slots: [slot],
        price_range: { low, high },
        fallback: listing.is_admin ? 'hometown-4bd' : null,
    };
}

const orEmpty = (value: string | null | undefined): string => value ?? '';

/** The typed fields of a draft, each empty when it was never filled. */
export function draftFields(
    draft: CallDraft,
): Record<
    | 'phoneE164'
    | 'zipcode'
    | 'serviceType'
    | 'description'
    | 'contactName'
    | 'contactEmail'
    | 'street'
    | 'city'
    | 'state',
    string
> {
    const addr = draft.address ?? {};
    return {
        phoneE164: orEmpty(draft.phone_e164),
        zipcode: orEmpty(draft.zipcode),
        serviceType: orEmpty(draft.service_type),
        description: orEmpty(draft.description),
        contactName: orEmpty(draft.contact_name),
        contactEmail: orEmpty(draft.contact_email),
        street: orEmpty(addr.street),
        city: orEmpty(addr.city),
        state: orEmpty(addr.state),
    };
}
