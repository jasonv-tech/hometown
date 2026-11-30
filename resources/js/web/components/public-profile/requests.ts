import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { CompanyProfile } from './types';

interface SaveReply {
    name_queued?: boolean;
    errors?: Record<string, string[] | undefined>;
    message?: string;
    error?: string;
}

export type SaveResult = { ok: true; message: string } | { ok: false; message: string };

/** An empty field is saved as nothing. */
const orNull = (value: string): string | null => value || null;

function payload(profile: CompanyProfile): Record<string, unknown> {
    return {
        name: profile.name,
        slug: orNull(profile.slug),
        bio: orNull(profile.bio),
        phone: orNull(profile.phone),
        email: orNull(profile.email),
        services: profile.services,
        facebook_url: orNull(profile.facebook_url),
        instagram_url: orNull(profile.instagram_url),
        youtube_url: orNull(profile.youtube_url),
    };
}

/** The form's first complaint, as the server words it. */
function firstProblem(data: SaveReply | null): string | undefined {
    if (data?.errors) return Object.values(data.errors)[0]?.[0];
    return data?.message ?? data?.error;
}

/** Saves the public page; what to tell the pro either way. Throws when the server could not be reached. */
export async function saveProfile(profile: CompanyProfile): Promise<SaveResult> {
    const res = await fetch('/portal/contractor/api/public-profile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload(profile)),
    });
    const data = await readJsonOrNull<SaveReply>(res);
    if (res.ok) {
        return {
            ok: true,
            message: data?.name_queued ? 'Page saved. Our team will review your new business name.' : 'Page saved.',
        };
    }
    if (res.status === 422) {
        return {
            ok: false,
            message: firstProblem(data) ?? 'We couldn’t save your profile. Check the form and try again.',
        };
    }
    return { ok: false, message: 'We couldn’t save your profile. Try again.' };
}
