import type { FormEvent, ReactElement, ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { Check, Heart, Loader2 } from 'lucide-react';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import { cn } from '@/lib/utils';
import type { Honeypot } from '@/web/components/contact/ContactForm';

/** One app or plugin people asked for: the curated list in resources/js/data/requestedPlugins.json, or one sent in and approved. */
export interface RequestedPlugin {
    slug: string;
    name: string;
    text: string;
    kind: string;
    type: string;
    /** Who uses it: the pro's app, or the webapp of the people who hire pros. */
    side: string;
    cats: string[];
    /** open: nobody built it. store, app: Hometown has it. coming: built and waiting on a partner. */
    state: string;
    store?: string;
    /** The price the people who asked for it had in mind. */
    price?: string;
}

/** What /requests/feed lays over the curated list: votes, developers, approved requests and this visitor's votes. */
export interface RequestsFeed {
    items: RequestedPlugin[];
    votes: Record<string, number>;
    builders: Record<string, number>;
    voted: string[];
}

export const EMPTY_FEED: RequestsFeed = { items: [], votes: {}, builders: {}, voted: [] };

export const BUILT = { store: 'In the store', app: 'In the app', coming: 'Coming' } as const;

export const isBuilt = (state: string): state is keyof typeof BUILT => state in BUILT;

export const requestUrl = (slug: string): string => `/requests/${slug}`;

export function useRequestsFeed(): RequestsFeed {
    const [feed, setFeed] = useState<RequestsFeed>(EMPTY_FEED);
    useEffect(() => {
        let alive = true;
        void fetch('/requests/feed', { headers: { Accept: 'application/json' } })
            .then(async (res) => (res.ok ? readJsonOrNull<RequestsFeed>(res) : null))
            .then((data) => {
                if (alive && data !== null) setFeed(data);
            })
            .catch(() => undefined);
        return () => {
            alive = false;
        };
    }, []);
    return feed;
}

/** "I want this": the count moves at once, and the server's number replaces it when it answers. */
export function VoteButton({
    slug,
    votes,
    voted,
    size = 'sm',
}: {
    slug: string;
    votes: number;
    voted: boolean;
    size?: 'sm' | 'lg';
}): ReactElement {
    const [count, setCount] = useState(votes);
    const [mine, setMine] = useState(voted);
    useEffect(() => {
        setCount(votes);
        setMine(voted);
    }, [votes, voted]);

    const vote = async (): Promise<void> => {
        if (mine) return;
        setMine(true);
        setCount(count + 1);
        try {
            const res = await fetch(`/requests/${slug}/vote`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            });
            const data = await readJsonOrNull<{ votes?: number }>(res);
            if (res.ok && data?.votes !== undefined) setCount(data.votes);
        } catch {
            // The tap stays counted on the screen; the next visit reads the real number.
        }
    };

    return (
        <button
            type="button"
            onClick={(event) => {
                event.preventDefault();
                event.stopPropagation();
                void vote();
            }}
            aria-pressed={mine}
            aria-label={mine ? `You want this. ${String(count)} want it` : `I want this. ${String(count)} want it`}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-sm border font-semibold tabular-nums transition-colors',
                size === 'lg' ? 'min-h-12 px-5 text-sm' : 'px-3 py-1.5 text-xs',
                mine ? 'border-foreground bg-primary text-primary-foreground' : 'border-foreground/40 bg-background text-foreground hover:border-foreground',
            )}
        >
            <Heart className={cn(size === 'lg' ? 'h-4 w-4' : 'h-3.5 w-3.5', mine ? 'fill-current' : '')} aria-hidden="true" />
            {size === 'lg' ? (mine ? 'You want this' : 'I want this') : null}
            <span>{String(count)}</span>
        </button>
    );
}

/** The spam check: a field people never see, and the time the page was served. */
function SpamCheck({ honeypot }: { honeypot: Honeypot | null }): ReactElement | null {
    if (honeypot === null) return null;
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

const inputClass =
    'mt-2 block w-full rounded-xl border border-border bg-background px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none';

function Labeled({ id, label, children }: { id: string; label: string; children: ReactNode }): ReactElement {
    return (
        <div>
            <label htmlFor={id} className="block text-sm font-medium text-foreground">
                {label}
            </label>
            {children}
        </div>
    );
}

type Sending = 'idle' | 'sending' | 'sent';

/** Posts a public form; null when it went in, else what to tell the person. */
async function postForm(url: string, form: HTMLFormElement): Promise<string | null> {
    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            body: new FormData(form),
        });
        // Only an answer that says it was sent counts: the spam check answers with a blank page.
        const data = await readJsonOrNull<{ sent?: boolean; errors?: Record<string, string[]>; message?: string }>(res);
        if (res.ok && data?.sent === true) return null;
        if (res.status === 429) return 'That was a lot at once. Wait a minute and try again.';
        const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
        return first ?? 'It didn’t go through. Try again in a minute.';
    } catch {
        return 'We couldn’t reach the server. Check your connection and try again.';
    }
}

function useForm(url: string): { state: Sending; error: string | null; submit: (event: FormEvent<HTMLFormElement>) => Promise<void> } {
    const [state, setState] = useState<Sending>('idle');
    const [error, setError] = useState<string | null>(null);
    const submit = async (event: FormEvent<HTMLFormElement>): Promise<void> => {
        event.preventDefault();
        setState('sending');
        setError(null);
        const problem = await postForm(url, event.currentTarget);
        setError(problem);
        setState(problem === null ? 'sent' : 'idle');
    };
    return { state, error, submit };
}

function SubmitRow({ sending, label, error }: { sending: boolean; label: string; error: string | null }): ReactElement {
    return (
        <div className="space-y-3">
            {error === null ? null : (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <button
                type="submit"
                disabled={sending}
                className="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground disabled:opacity-60"
            >
                {sending ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : null}
                {label}
            </button>
        </div>
    );
}

function Sent({ title, text }: { title: string; text: string }): ReactElement {
    return (
        <div className="py-6 text-center" role="status">
            <span className="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-primary">
                <Check className="h-6 w-6" aria-hidden="true" />
            </span>
            <p className="mt-4 font-semibold">{title}</p>
            <p className="mt-1 text-sm text-muted-foreground">{text}</p>
        </div>
    );
}

/** Ask for an app or plugin that is not on the list. The team approves it before it shows. */
export function RequestDialog({
    open,
    onOpenChange,
    honeypot,
    side,
    categories,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    honeypot: Honeypot | null;
    side: string;
    categories: string[];
}): ReactElement {
    const { state, error, submit } = useForm('/requests');
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Request an app or plugin</DialogTitle>
                    <DialogDescription>Tell us what you need. Once we review it, it goes on the list for developers to build.</DialogDescription>
                </DialogHeader>
                {state === 'sent' ? (
                    <Sent title="Thanks, we got it." text="We'll review it and add it to the list. If we have a question, we'll email you." />
                ) : (
                    <form onSubmit={(event) => void submit(event)} className="relative space-y-4">
                        <SpamCheck honeypot={honeypot} />
                        <Labeled id="req-name" label="What should it be called?">
                            <input id="req-name" name="name" required minLength={3} maxLength={80} placeholder="Gate code reminders" className={inputClass} />
                        </Labeled>
                        <Labeled id="req-text" label="What should it do?">
                            <textarea id="req-text" name="text" required minLength={10} maxLength={600} rows={4} placeholder="Text the pro the gate code the morning of the job." className={inputClass} />
                        </Labeled>
                        <div className="grid grid-cols-2 gap-3">
                            <Labeled id="req-side" label="Who is it for?">
                                <select id="req-side" name="side" defaultValue={side} className={inputClass}>
                                    <option value="pros">Pros</option>
                                    <option value="web">Customers</option>
                                </select>
                            </Labeled>
                            <Labeled id="req-kind" label="Kind">
                                <select id="req-kind" name="kind" defaultValue="plugin" className={inputClass}>
                                    <option value="plugin">Plugin</option>
                                    <option value="app">App</option>
                                </select>
                            </Labeled>
                        </div>
                        <Labeled id="req-category" label="Category (optional)">
                            <select id="req-category" name="category" defaultValue="" className={inputClass}>
                                <option value="">Not sure</option>
                                {categories.map((name) => (
                                    <option key={name} value={name}>
                                        {name}
                                    </option>
                                ))}
                            </select>
                        </Labeled>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <Labeled id="req-you" label="Your name">
                                <input id="req-you" name="requester_name" required maxLength={80} autoComplete="name" className={inputClass} />
                            </Labeled>
                            <Labeled id="req-email" label="Email">
                                <input id="req-email" name="requester_email" type="email" required maxLength={190} autoComplete="email" className={inputClass} />
                            </Labeled>
                        </div>
                        <SubmitRow sending={state === 'sending'} label="Send the request" error={error} />
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}

/** "I'll build this": the team writes back to the developer. */
export function BuildForm({
    slug,
    honeypot,
    onSent,
}: {
    slug: string;
    honeypot: Honeypot | null;
    onSent: () => void;
}): ReactElement {
    const { state, error, submit } = useForm(`/requests/${slug}/build`);
    useEffect(() => {
        if (state === 'sent') onSent();
    }, [state, onSent]);

    if (state === 'sent') {
        return <Sent title="Thanks, it's with our team." text="We'll email you about building it: access to the Business API, the store listing and the 85% you keep." />;
    }
    return (
        <form onSubmit={(event) => void submit(event)} className="relative space-y-4">
            <SpamCheck honeypot={honeypot} />
            <div className="grid gap-3 sm:grid-cols-2">
                <Labeled id="b-name" label="Your name or company">
                    <input id="b-name" name="name" required maxLength={80} autoComplete="name" className={inputClass} />
                </Labeled>
                <Labeled id="b-email" label="Email">
                    <input id="b-email" name="email" type="email" required maxLength={190} autoComplete="email" className={inputClass} />
                </Labeled>
            </div>
            <Labeled id="b-link" label="Your work: GitHub, site or portfolio (optional)">
                <input id="b-link" name="link" type="url" maxLength={255} placeholder="https://" className={inputClass} />
            </Labeled>
            <Labeled id="b-note" label="Anything we should know (optional)">
                <textarea id="b-note" name="note" maxLength={1000} rows={3} className={inputClass} />
            </Labeled>
            <SubmitRow sending={state === 'sending'} label="I'll build this" error={error} />
        </form>
    );
}
