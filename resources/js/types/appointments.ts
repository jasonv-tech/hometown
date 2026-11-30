import type { User, Company } from './user';

type AppointmentStatus =
    'scheduled' | 'on_route' | 'arrived' | 'in_progress' | 'completed' | 'cancelled' | 'rescheduled' | 'pending';

export interface Appointment {
    id: number;
    listing_id: number;
    listing_package_id: number | null;
    user_id: number;
    company_id: number;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
    price_range: string | null;
    details: string | null;
    ordered_at: string;
    scheduled_at: string | null;
    coupon_code: string | null;
    contact_phone: string | null;
    time_estimate_minutes: number | null;
    funds_paid: number | null;
    status: AppointmentStatus;
    rating: number | null;
    review: string | null;
    created_at: string;
    updated_at: string;
    deleted_at: string | null;
    listing?: Listing;
    user?: User;
    company?: Company;
    address?: string;
}

interface Listing {
    id: number;
    title: string;
    description: string | null;
    company_id: number;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
    is_active: boolean;
    created_at: string;
    updated_at: string;
}
