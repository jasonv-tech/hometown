export interface CustomerAddress {
    id: number;
    label: string | null;
    line1: string | null;
    line2: string | null;
    city: string | null;
    state: string | null;
    zipcode: string | null;
    is_default: boolean;
}

export interface CustomerLookup {
    customer: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        phone_masked: string;
        profile_picture: string | null;
    } | null;
    history: {
        appointments_count: number;
        last_appointment_at: string | null;
    } | null;
    addresses: CustomerAddress[];
}

export interface Slot {
    start: string;
    end: string;
    company_id: number | null;
    listing_id?: number | null;
    package_id?: number | null;
    duration_minutes?: number;
}

interface ContractorSuggestion {
    id: number;
    company_id: number;
    listing_id: number | null;
    name: string;
    avatar: string | null;
    distance_km: number | null;
    rating: number | null;
    price_low: number | null;
    price_high: number | null;
    next_available: string | null;
    is_hometown_fallback: boolean;
}

interface QuoteScope {
    size: 'small' | 'medium' | 'large';
    reasons: string[];
    estimate_required: boolean;
}

export interface Quote {
    contractors_in_zone: number;
    suggestions: ContractorSuggestion[];
    slots: Slot[];
    price_range: { low: number | null; high: number | null };
    fallback: 'hometown-4bd' | null;
    scope?: QuoteScope;
}

export interface CopilotScript {
    id: string;
    label: string;
    text: string;
}
export interface CopilotObjection {
    id: string;
    label: string;
    response: string;
}
