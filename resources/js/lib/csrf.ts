/** The page's CSRF token, for a fetch that changes something; Laravel prints it in <meta name="csrf-token">. */
export function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}
