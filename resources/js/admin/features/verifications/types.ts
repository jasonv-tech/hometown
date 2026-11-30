import type { ApprovalState } from '@/admin/patterns/approval-question';

export type DocStatus = 'pending' | 'approved' | 'rejected';
export type VerificationStatus = 'unverified' | 'under_review' | 'verified' | 'rejected';

export interface Doc {
    id: number;
    type: string;
    status: DocStatus;
    original_name: string | null;
    mime_type: string | null;
    size_bytes: number | null;
    uploaded_at: string | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    preview_url: string;
}

export interface Contractor {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
    contractor_verification_status: VerificationStatus;
    verification_submitted_at: string | null;
    verification_reviewed_at: string | null;
    verification_rejection_reason: string | null;
    companies?: {
        id: number;
        name: string;
        primary_specialty: string | null;
        service_area: string | null;
        zipcode: string | null;
        hourly_rate: string | null;
    }[];
}

export interface VerificationProps {
    contractor: Contractor;
    documents: Doc[];
    /** What approving needs, by the rule both queues use. */
    approval: Omit<ApprovalState, 'first_name' | 'id_url'>;
}

export const TYPE_LABELS: Record<string, string> = {
    id_front: 'Government ID (front)',
    id_back: 'Government ID (back)',
    business_license: 'Business license',
    insurance: 'Liability insurance',
    w9: 'W-9 form',
    other: 'Other',
};

export const VERIFICATION: Record<
    VerificationStatus,
    { label: string; tone: 'success' | 'warning' | 'destructive' | 'neutral' }
> = {
    unverified: { label: 'Unverified', tone: 'neutral' },
    under_review: { label: 'Under review', tone: 'warning' },
    verified: { label: 'Verified', tone: 'success' },
    rejected: { label: 'Rejected', tone: 'destructive' },
};
