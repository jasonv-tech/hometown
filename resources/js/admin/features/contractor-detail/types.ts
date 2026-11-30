import type { Checklist } from '@/admin/features/contractor-features/types';
import { formatDate } from '@/admin/lib/formatters';

export interface Company {
    id: number;
    name: string;
    zipcode: string | null;
    service_area?: string | null;
    service_radius_km?: number | null;
    is_active: boolean;
    listings?: { id: number; title: string; price: number }[];
}

export interface Appointment {
    id: number;
    scheduled_at: string | null;
    status: string;
    service: string;
    /** Null when the job has no customer on file. */
    customer: string | null;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
}

export interface Reputation {
    tier: string;
    xp: number;
    next_tier: string | null;
    next_tier_min_xp: number | null;
    perks: string[];
    priority_boost: number;
    referrals_given: number;
    referrals_received: number;
    connections_count: number;
}

export interface ReferralRow {
    id: number;
    status: string;
    direction: 'out' | 'in';
    counterparty: string;
    service: string;
    created_at: string;
}

export interface ConnectionRow {
    id: number;
    user: { id: number; name: string; email: string } | null;
    trust_level: number;
    created_at: string;
}

export interface ContractorDetailProps {
    contractor: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        companies: Company[];
    };
    /** "Biloxi, MS 39531", "ZIP 39531" when the town is not known, or null without a ZIP. */
    service_area: string | null;
    upcoming_appointments: Appointment[];
    stats: {
        total_appointments: number;
        completed: number;
        upcoming: number;
        /** Booked for a day that has passed, never closed. */
        past_due: number;
        rating: number | null;
        /** How many reviews the rating comes from. */
        reviews: number;
    };
    reputation?: Reputation | null;
    recent_referrals?: ReferralRow[];
    connections?: ConnectionRow[];
    plan?: Plan | null;
    /** The plan the team gives and each panel and feature, as the account has them now. */
    features: Checklist;
}

export interface Plan {
    paying: 'Workforce' | 'Pro' | null;
    giveaway_ends: string | null;
    giveaway_active: boolean;
    kept_free_until: string | null;
}

export const longDate = (day: string): string => formatDate(day, 'MMMM d, yyyy');

/** One sentence on what this pro has now and what the end of the giveaway does to it. */
export function planSummary(plan: Plan): string {
    if (plan.paying) return `Pays for ${plan.paying} through the app store.`;
    if (plan.kept_free_until) return `On the full plan for free until ${longDate(plan.kept_free_until)}.`;
    if (plan.giveaway_active && plan.giveaway_ends) {
        return `Free like everyone until ${longDate(plan.giveaway_ends)}. After that, only the free tools unless they choose a plan.`;
    }
    return 'Free tools only. No plan.';
}

export type Contractor = ContractorDetailProps['contractor'];
