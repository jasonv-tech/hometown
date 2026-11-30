export interface Company {
    id: number;
    name: string;
    zipcode: string | null;
    service_area: string | null;
    service_radius_km: number | null;
    business_phone: string | null;
    business_email: string | null;
    primary_specialty: string | null;
    is_active: boolean;
    is_admin?: boolean;
}

export interface Reputation {
    tier: string;
    xp: number;
    jobs: number;
    referrals_given: number;
    referrals_received: number;
    connections: number;
}

export interface Contractor {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    is_active: boolean;
    companies: Company[];
    reputation?: Reputation;
}

interface TierOption {
    value: string;
    label: string;
}

export interface ContractorsProps {
    contractors: {
        data: Contractor[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    filters: { q?: string; tier?: string; sort?: string };
    tiers?: TierOption[];
    pending_count: number;
}
