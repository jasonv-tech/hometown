import type { ApprovalState } from '@/admin/patterns/approval-question';

interface Company {
    id: number;
    name: string;
    primary_specialty: string | null;
    business_phone: string | null;
    business_email: string | null;
    business_address: string | null;
    website: string | null;
    zipcode: string | null;
    service_area: string | null;
    service_radius_km: number | null;
    has_coords: boolean;
}

export interface Pending {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
    email_verified_at: string | null;
    company: Company | null;
    specialties: string[];
    services: string[];
    services_count: number;
    /** Verified pros of the same trade already covering this pro's area. */
    trade_coverage: number;
    /** What their profile still needs, in the team's words; empty when it is complete. */
    missing: string[];
    id_status: ApprovalState['id_status'];
    id_url: string | null;
    ready: boolean;
    created_at: string;
}

export const approvalOf = (c: Pending): ApprovalState => ({
    ...c,
    primary_specialty: c.company?.primary_specialty ?? null,
});

export interface PendingProps {
    contractors: {
        data: Pending[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    /** Over the whole queue: who can be approved now, and who is still missing what approval needs. */
    counts: { ready: number; missing: number };
    filters: { q?: string; show?: 'ready' | 'missing' | null };
}

export type Show = 'all' | 'ready' | 'missing';
