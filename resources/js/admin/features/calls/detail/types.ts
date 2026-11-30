export interface CallDraftRecord {
    id: number;
    status: string;
    phone_e164: string | null;
    zipcode: string | null;
    service_type: string | null;
    description: string | null;
    contact_name: string | null;
    contact_email: string | null;
    selected_slot_start: string | null;
    selected_slot_end: string | null;
    appointment_id: number | null;
    customer_user_id: number | null;
    suggested_contractor_id: number | null;
    suggested_listing_id: number | null;
    suggested_package_id: number | null;
    address_json: {
        street?: string | null;
        city?: string | null;
        state?: string | null;
        zipcode?: string | null;
    } | null;
    snapshot: Record<string, unknown> | null;
    locked_by_user_id: number | null;
    locked_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface CallDetailProps {
    draft: CallDraftRecord;
    rep: { id: number; name: string; email: string } | null;
    customer: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        addresses: {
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
        company: { id: number; name: string; is_admin: boolean } | null;
        packages: {
            id: number;
            title: string | null;
            description: string | null;
            price_min: number | null;
            price_max: number | null;
            price_range: string | null;
            time_estimate_hours: number | null;
        }[];
    } | null;
    selected_package: {
        id: number;
        title: string | null;
        description: string | null;
        price_min: number | null;
        price_max: number | null;
        price_range: string | null;
        time_estimate_hours: number | null;
    } | null;
    appointment: {
        id: number;
        status: string;
        scheduled_at: string | null;
        listing_title: string | null;
        company_name: string | null;
    } | null;
}

export type Customer = NonNullable<CallDetailProps['customer']>;
export type Listing = NonNullable<CallDetailProps['listing']>;
export type CallPackage = NonNullable<CallDetailProps['selected_package']>;
export type Booking = NonNullable<CallDetailProps['appointment']>;
