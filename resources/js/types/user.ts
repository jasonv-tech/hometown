export interface User {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    email_verified_at: string | null;
    phone: string | null;
    language: string;
    timezone: string;
    country: string;
    email_notifications: boolean;
    sms_notifications: boolean;
    notify_email_for_updates: boolean;
    notify_sms_for_updates: boolean;
    is_contractor: boolean;
    contractor_status: 'pending' | 'approved' | 'rejected';
    contractor_reviewed_at: string | null;
    contractor_reviewed_by: number | null;
    contractor_rejection_reason: string | null;
    /** Whether Homie may book this pro with new customers: only once verified. */
    contractor_verification_status?: 'unverified' | 'under_review' | 'verified' | 'rejected';
    is_dual_profile: boolean;
    active_profile: 'client' | 'contractor';
    is_active: boolean;
    joined_at: string;
    /** When the account was made: the privacy notice shows to accounts older than the policy's last change. */
    created_at?: string | null;
    profile_picture: string | null;
    role: string;
    can_switch_profiles: boolean;
    email_verified: boolean;
    company?: Company;
    addresses?: Address[];
    defaultAddress?: Address;
}

export interface ProfileContext {
    canSwitch: boolean;
    activeProfile: 'client' | 'contractor';
    isDualProfile: boolean;
    isContractor: boolean;
    canBecomeContractor: boolean;
    canBecomeClient: boolean;
    hasApiAccess?: boolean;
    /** The paths of the portal panels the team switched off for this pro; the menu leaves them out. */
    closedPaths?: string[];
}

export interface Company {
    id: number;
    name: string;
    logo_url: string | null;
    owner_id: number;
    phone: string | null;
    email: string | null;
    description: string | null;
    address?: Address;
}

interface Address {
    id: number;
    addressable_type: string;
    addressable_id: number;
    line1: string;
    line2: string | null;
    city: string;
    state: string;
    zipcode: string;
    country: string;
    is_default: boolean;
}

/** The signed-in person and their profiles, as every portal page takes them. */
export interface PortalPageProps {
    user: User | null;
    profileContext: ProfileContext | null;
}
