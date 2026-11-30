interface SharedAuthUser {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    role: string;
    profile_picture: string | null;
    language: string | null;
    timezone: string | null;
}

/** What every admin page receives; Inertia's page props allow any other key a page adds. */
export interface SharedProps {
    [key: string]: unknown;
    auth: { user: SharedAuthUser | null };
    flash: { success?: string; error?: string; info?: string };
    csrf_token: string;
    /** Support tickets open or in progress. */
    open_tickets?: number;
}
