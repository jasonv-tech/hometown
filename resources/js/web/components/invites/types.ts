export interface InviteRow {
    id: number;
    token: string;
    short_code: string;
    invite_url: string | null;
    email: string | null;
    first_name: string | null;
    /** The pro's record the link opens, when the contact matched one. */
    customer_name: string | null;
    status: string;
    expires_at: string | null;
    consumed_at: string | null;
    created_at: string | null;
}

export interface Stats {
    total: number;
    pending: number;
    accepted: number;
    expired: number;
}

// Nothing is emailed or texted from here: the pro creates a link and sends it themselves. The form offered "Send via
// Email" and "Text message" and sent nothing.
export interface InviteFormData {
    first_name: string;
    email: string;
    message: string;
}

export const EMPTY_INVITE_FORM: InviteFormData = {
    first_name: '',
    email: '',
    message: '',
};
