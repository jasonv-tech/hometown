/** An address saved with no street: only its town, state or ZIP. */
export interface SavedPlace {
    city?: string | null;
    state?: string | null;
    zipcode?: string | null;
}

/**
 * Where a job with no street is, and that the street is missing: the place as the server words it ("Biloxi, MS 39531",
 * or "ZIP 39507" when the town is not known), or what the customer's saved address has. A ZIP alone read as the address
 * itself.
 */
export function noStreetYet(area: string | null, saved?: SavedPlace | null): string {
    const place =
        area ?? [saved?.city, [saved?.state, saved?.zipcode].filter(Boolean).join(' ')].filter(Boolean).join(', ');

    return `${place || 'No address'} · no street yet`;
}
