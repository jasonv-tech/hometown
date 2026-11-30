import { csrfToken } from '@/lib/csrf';

interface Answer {
    redirect?: unknown;
    error?: unknown;
    errors?: unknown;
}

/** The first validation message of a 422, or the error line of any other refusal. */
function messageOf(answer: Answer): string | null {
    if (typeof answer.errors === 'object' && answer.errors !== null) {
        const first: unknown = Object.values(answer.errors)[0];
        if (Array.isArray(first) && typeof first[0] === 'string') return first[0];
    }
    return typeof answer.error === 'string' ? answer.error : null;
}

/**
 * POSTs to a portal endpoint that answers { redirect } when it worked and goes there.
 * Otherwise it returns the sentence to show: the server's own, or the fallback.
 */
export async function postAndFollow(
    url: string,
    body: Record<string, unknown> | null,
    fallback: string,
): Promise<string> {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            ...(body === null ? {} : { body: JSON.stringify(body) }),
        });
        // A server error comes back as a page, not JSON: that is not a lost connection.
        const data: unknown = await response.json().catch(() => null);
        const answer: Answer = typeof data === 'object' && data !== null ? data : {};
        if (response.ok && typeof answer.redirect === 'string') {
            window.location.href = answer.redirect;
            return '';
        }
        if (response.status === 419) return 'Your session expired. Reload the page and try again.';
        return messageOf(answer) ?? fallback;
    } catch {
        return 'We couldn’t reach Hometown Workforce. Check your connection and try again.';
    }
}
