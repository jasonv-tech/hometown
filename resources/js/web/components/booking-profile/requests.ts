import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { QuoteRequestForm } from './types';

/** What is missing before the request can go, or null when it is ready. */
export function missingFrom(form: QuoteRequestForm): string | null {
    if (!form.name.trim() || !form.description.trim()) return 'Add your name and what you need done.';
    if (!form.email.trim() && !form.phone.trim()) return 'Add an email or a phone number so they can reach you.';
    return null;
}

/** Sends the request to the business; null when it went through, else what to tell the customer. */
export async function sendQuoteRequest(slug: string, form: QuoteRequestForm, website: string): Promise<string | null> {
    const res = await fetch(`/b/${encodeURIComponent(slug)}/request`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify({ ...form, website }),
    });
    if (res.status === 429) return 'You’ve sent a few already. Try again in a few minutes.';
    if (res.ok) return null;
    const data = await readJsonOrNull<{ errors?: Record<string, string[] | undefined> }>(res);
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
    return first ?? 'We couldn’t send your request. Try again.';
}

/** How the business can reach the customer, as the confirmation says it. */
export function reachBy(form: QuoteRequestForm): string {
    const phone = form.phone.trim() !== '';
    if (phone && form.email.trim()) return 'by phone or email';
    return phone ? 'by phone' : 'by email';
}
