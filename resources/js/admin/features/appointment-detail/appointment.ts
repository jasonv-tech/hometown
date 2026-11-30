export interface HistoryEntry {
    id: number;
    status: string | number;
    status_label: string;
    note: string | null;
    actor: string;
    created_at: string | null;
}

export interface RelatedDraft {
    id: number;
    status: string;
    phone_e164: string | null;
    updated_at: string;
}

export interface AppointmentDetailProps {
    appointment: {
        id: number;
        status: string | number;
        scheduled_at: string | null;
        price: number | null;
        price_min: number | null;
        price_max: number | null;
        price_range: string | null;
        details: string | null;
        source: string | null;
        contact_phone: string | null;
        time_estimate_minutes: number | null;
        listing_package_id: number | null;
        listing_id: number | null;
        created_by_ai: boolean;
        service_title: string | null;
        service_description: string | null;
        service_intent: string | null;
        service_address: string | null;
        cancellation_reason: CancellationReason | null;
        user: {
            id: number;
            first_name: string;
            last_name: string;
            email: string;
            phone: string | null;
            addresses?: {
                id: number;
                label: string | null;
                line1: string | null;
                city: string | null;
                state: string | null;
                zipcode: string | null;
                is_default: boolean;
            }[];
        } | null;
        listing: {
            id: number;
            title: string;
            description: string | null;
            company_id: number | null;
            packages?: {
                id: number;
                title: string | null;
                description: string | null;
                price_min: number | null;
                price_max: number | null;
                price_range: string | null;
                time_estimate_hours: number | null;
            }[];
        } | null;
        company: { id: number; name: string; owner_id: number | null; is_admin?: boolean } | null;
    };
    selected_package: {
        id: number;
        title: string | null;
        description: string | null;
        price_min: number | null;
        price_max: number | null;
        price_range: string | null;
        time_estimate_hours: number | null;
    } | null;
    history: HistoryEntry[];
    related_drafts: RelatedDraft[];
    allowed_transitions: { value: string; label: string; destructive: boolean }[];
    current_status_label: string;
    /** Booked by text, or put on the calendar by the pro in the app: the account on the row is not the customer's. */
    customer_without_account: {
        name: string | null;
        phone: string | null;
        email: string | null;
        how: 'text' | 'app' | 'none';
        /** They texted STOP to the pro's line: nothing reaches them by text. */
        texts_off?: boolean;
    } | null;
    /** Why the team ended it, as they wrote it. */
    team_note: string | null;
    /** Booked for a later day where the jobs happen: on the way and started wait for it. */
    later_day: boolean;
    /** No street yet: where the job is, "Biloxi, MS 39530" or "ZIP 39531". */
    area: string | null;
    chat: {
        thread_id: number;
        is_guest: boolean;
        messages: {
            id: number;
            role: string;
            user_id: number | null;
            content: string;
            created_at: string | null;
        }[];
    } | null;
    ai_chat: {
        thread_id: number;
        /** The conversation Homie stamped with this job; false for the customer's last one before it. */
        linked: boolean;
        is_guest: boolean;
        attachments_total: number;
        messages: {
            id: number;
            role: string;
            user_id: number | null;
            content: string;
            created_at: string | null;
            attachments: {
                id: string;
                mime_type: string | null;
                size: number | null;
                original_name: string | null;
                width: number | null;
                height: number | null;
                url: string;
                thumbnail_url: string | null;
            }[];
        }[];
    } | null;
    assignable_companies: {
        id: number;
        name: string;
        is_admin: boolean;
        service_area: string | null;
        zipcode: string | null;
        phone: string | null;
    }[];
    /** A booking still ahead: a job done, called off, under way or past its hour stays with its pro. */
    can_reassign: boolean;
}

export type Appointment = AppointmentDetailProps['appointment'];
export type Transition = AppointmentDetailProps['allowed_transitions'][number];
export type NoAccount = NonNullable<AppointmentDetailProps['customer_without_account']>;
export type Address = NonNullable<NonNullable<Appointment['user']>['addresses']>[number];

/** "45 min", "about 8 hours": one way to say how long a job takes. */
export function duration(minutes: number): string {
    if (minutes < 60) return `${String(minutes)} min`;
    const hours = Math.round((minutes / 60) * 10) / 10;
    return `about ${String(hours)} ${hours === 1 ? 'hour' : 'hours'}`;
}

/** The codes App\Enums\CancellationReason stores. */
export type CancellationReason =
    | 'pro_cancelled'
    | 'customer_cancelled'
    | 'customer_says_it_did_not_happen'
    | 'pro_says_it_did_not_happen'
    | 'account_deleted'
    | 'auto_cancelled_inactivity'
    | 'auto_cancelled_conversation_inactive'
    | 'team_cancelled'
    | 'team_declined'
    | 'team_says_it_did_not_happen';

/** A label that is only the customer's phone number, written any way. */
export function samePhone(label: string, phone: string | null | undefined): boolean {
    const digits = (s: string) => s.replace(/\D/g, '').slice(-10);
    return !!phone && digits(label).length === 10 && digits(label) === digits(phone);
}

/** Why a booking ended, in words. The record keeps a code; what the admin typed is the team note beside it. */
export function endingReason(code: CancellationReason | null): string | null {
    if (!code) return null;
    const known: Record<CancellationReason, string> = {
        pro_cancelled: 'The pro cancelled it before the visit.',
        customer_cancelled: 'The customer cancelled it, from their account or in the chat.',
        customer_says_it_did_not_happen: 'The customer said the visit didn’t happen.',
        pro_says_it_did_not_happen: 'The pro said the visit didn’t happen.',
        account_deleted: 'The customer or the pro deleted their account.',
        auto_cancelled_inactivity: 'Nobody marked it done in time after the visit, so it was cancelled automatically.',
        auto_cancelled_conversation_inactive: 'The conversation went quiet before it was confirmed.',
        team_cancelled: 'Our team cancelled it.',
        team_declined: 'Our team declined it.',
        team_says_it_did_not_happen: 'Our team said the visit didn’t happen.',
    };
    return known[code];
}
