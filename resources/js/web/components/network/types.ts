export interface Contact {
    id: number;
    first_name?: string;
    last_name?: string;
    email?: string;
    profile_picture?: string | null;
}

export interface Connection {
    id: number;
    status: 'pending' | 'accepted' | 'blocked';
    trust_level: number;
    invited_via?: string | null;
    created_at?: string;
    contact?: Contact | null;
}

export interface Invite {
    id: number;
    status: string;
    from?: Contact | null;
    created_at?: string;
}

export interface Stats {
    accepted: number;
    pending_sent: number;
    pending_received: number;
}

/** The two letters on a pro's avatar, or a question mark when there is no name. */
export const initials = (c?: Contact | null): string =>
    `${c?.first_name?.[0] ?? ''}${c?.last_name?.[0] ?? ''}`.toUpperCase() || '?';

/** The pros whose name or email has the search in it; every pro when the search is empty. */
export function matchingPros(directory: Contact[], search: string): Contact[] {
    const q = search.trim().toLowerCase();
    if (!q) return directory;
    return directory.filter(
        (c) =>
            `${c.first_name ?? ''} ${c.last_name ?? ''}`.toLowerCase().includes(q) ||
            (c.email ?? '').toLowerCase().includes(q),
    );
}
