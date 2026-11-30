import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { Loader2 } from 'lucide-react';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import { Field } from './ContactParts';

type FormState = 'idle' | 'submitting' | 'success' | 'error';

/** The spam check's field and signed time, from SplashController::contact. */
export interface Honeypot {
    name: string;
    valid_from_field: string;
    valid_from: string;
}

/** The account someone signed in writes as; the page names it instead of asking. */
export interface Sender {
    name: string | null;
    email: string | null;
}

export interface ContactSubmission {
    state: FormState;
    error: string | null;
    submit: (e: FormEvent<HTMLFormElement>) => Promise<void>;
    reset: () => void;
}

export function useContactSubmission(): ContactSubmission {
    const [state, setState] = useState<FormState>('idle');
    const [error, setError] = useState<string | null>(null);
    const submit = async (e: FormEvent<HTMLFormElement>): Promise<void> => {
        e.preventDefault();
        setState('submitting');
        setError(null);
        const form = e.currentTarget;
        try {
            const res = await fetch('/contact', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: new FormData(form),
            });
            // Only an answer that says it was sent counts: the spam check answers with a blank page.
            const data = await readJsonOrNull<{ sent?: boolean; errors?: Record<string, string[]> }>(res);
            if (res.ok && data?.sent) {
                setState('success');
                form.reset();
                return;
            }
            setState('error');
            const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
            setError(firstError ?? 'Your message didn’t go through. Try again, or call us at (601) 385-1449.');
        } catch {
            setState('error');
            setError('We couldn’t reach the server. Check your connection and try again.');
        }
    };
    return {
        state,
        error,
        submit,
        reset: () => {
            setState('idle');
        },
    };
}

/** The spam check: a field people never see, and the time the page was served. */
function SpamCheck({ honeypot }: { honeypot: Honeypot }): ReactElement {
    return (
        <>
            <input
                type="text"
                name={honeypot.name}
                defaultValue=""
                tabIndex={-1}
                autoComplete="off"
                aria-hidden="true"
                className="pointer-events-none absolute left-[-9999px] opacity-0"
            />
            <input type="hidden" name={honeypot.valid_from_field} value={honeypot.valid_from} />
        </>
    );
}

/** Signed in, the page names who writes; otherwise it asks. */
function From({ sender }: { sender: Sender | null }): ReactElement {
    return sender ? (
        <div>
            <p className="block text-sm font-medium text-foreground">From</p>
            <p className="mt-2 rounded-xl border border-border bg-muted/50 px-4 py-3 text-sm text-foreground">
                {[sender.name, sender.email].filter(Boolean).join(' · ') || 'Your account'}
            </p>
        </div>
    ) : (
        <>
            <Field
                id="name"
                label="Your name"
                name="name"
                type="text"
                required
                autoComplete="name"
                placeholder="Jane Doe"
            />
            <Field
                id="email"
                label="Email"
                name="email"
                type="email"
                required
                autoComplete="email"
                placeholder="jane@example.com"
            />
        </>
    );
}

export function ContactForm({
    honeypot,
    sender,
    submission,
}: {
    honeypot: Honeypot | null;
    sender: Sender | null;
    submission: ContactSubmission;
}): ReactElement {
    const { error, submit } = submission;
    const submitting = submission.state === 'submitting';
    return (
        <form onSubmit={(a) => void submit(a)} className="space-y-5" noValidate>
            {honeypot ? <SpamCheck honeypot={honeypot} /> : null}
            <From sender={sender} />
            <Field
                id="subject"
                label="Subject"
                name="subject"
                type="text"
                required
                placeholder="A question about a job"
                // A page can send someone here with the subject already said: /contact?subject=...
                defaultValue={new URLSearchParams(window.location.search).get('subject') ?? undefined}
            />

            <div>
                <label htmlFor="message" className="block text-sm font-medium text-foreground">
                    Message
                </label>
                <textarea
                    id="message"
                    name="message"
                    rows={5}
                    required
                    minLength={10}
                    placeholder="Tell us a little about your question or request…"
                    className="mt-2 block w-full resize-y rounded-xl border border-border bg-background px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
                />
            </div>

            {error ? (
                <div
                    role="alert"
                    className="rounded-xl border-l-4 border-destructive bg-destructive px-4 py-3 text-sm font-medium text-destructive-foreground"
                >
                    {error}
                </div>
            ) : null}

            <button
                type="submit"
                disabled={submitting}
                className="inline-flex w-full items-center justify-center gap-2 rounded-full bg-foreground px-6 py-3.5 text-sm font-medium text-background transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none disabled:opacity-70"
            >
                {submitting ? (
                    <>
                        <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                        Sending…
                    </>
                ) : (
                    'Send message'
                )}
            </button>

            <p className="text-center text-xs text-muted-foreground">
                By sending this form you agree to our{' '}
                <a
                    href="/privacy-policy"
                    className="rounded font-medium text-foreground underline decoration-foreground/40 underline-offset-4 hover:decoration-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                >
                    privacy policy
                </a>
                .
            </p>
        </form>
    );
}
