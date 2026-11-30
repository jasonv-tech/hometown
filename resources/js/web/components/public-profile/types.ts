export interface CompanyProfile {
    id: number;
    name: string;
    slug: string;
    bio: string;
    phone: string;
    email: string;
    services: string[];
    facebook_url: string;
    instagram_url: string;
    youtube_url: string;
    gallery_urls: string[];
}

const EMPTY: CompanyProfile = {
    id: 0,
    name: '',
    slug: '',
    bio: '',
    phone: '',
    email: '',
    services: [],
    facebook_url: '',
    instagram_url: '',
    youtube_url: '',
    gallery_urls: [],
};

/** The fields the server actually sent; a missing or null one keeps the fallback. */
function sentFields(saved: Record<string, unknown>): Partial<CompanyProfile> {
    return Object.fromEntries(Object.entries(saved).filter(([, v]) => v !== null && v !== undefined));
}

/** What the form starts with: the saved page, else the company's and the account's details. */
export function initialProfile(
    saved: Partial<CompanyProfile>,
    company: { name?: string | null; phone?: string | null; email?: string | null } | null | undefined,
    accountEmail: string | undefined,
): CompanyProfile {
    const fromAccount = {
        name: company?.name ?? '',
        phone: company?.phone ?? '',
        email: company?.email ?? accountEmail ?? '',
    };
    return { ...EMPTY, ...fromAccount, ...sentFields({ ...saved }) };
}
