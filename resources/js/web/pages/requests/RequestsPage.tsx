import type { ReactElement } from 'react';
import { useMemo, useState } from 'react';
import { ArrowRight, Check, Search } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { cn } from '@/lib/utils';
import { portalStore } from '@/web/components/store/types';
import type { Honeypot } from '@/web/components/contact/ContactForm';
import requested from '@/data/requestedPlugins.json';
import { BUILT, isBuilt, RequestDialog, requestUrl, useRequestsFeed, VoteButton, type RequestedPlugin } from './requestsShared';

const CURATED = requested as RequestedPlugin[];
const EVERY = 'All';
const PAGE = 48;

const SIDES = [
    { key: 'pros', label: 'For pros', text: 'Tools for the Hometown app a pro runs the business from.' },
    { key: 'web', label: 'For customers', text: 'Tools for the homeowners, landlords, realtors and investors who hire pros.' },
] as const;

const KINDS = [
    { key: EVERY, label: 'Apps and plugins' },
    { key: 'app', label: 'Apps' },
    { key: 'plugin', label: 'Plugins' },
] as const;

const SORTS = [
    { key: 'list', label: 'Featured' },
    { key: 'wanted', label: 'Most wanted' },
] as const;

/** Where a card leads: the store for what is in it, the request's own page for the rest. */
function hrefOf(item: RequestedPlugin): string {
    if (item.state === 'store' && item.store !== undefined) return portalStore(item.store);
    return requestUrl(item.slug);
}

/**
 * A request as a ticket: what it is and where it stands on the strip, the ask in the body, and who wants it at the
 * foot. The same language as the work orders on /developers.
 */
function RequestCard({ item, votes, voted, builders }: { item: RequestedPlugin; votes: number; voted: boolean; builders: number }): ReactElement {
    const built = isBuilt(item.state) ? BUILT[item.state] : null;
    return (
        <article className="group relative flex h-full flex-col rounded-md border border-foreground bg-background transition-colors hover:bg-muted/60">
            <span className="flex items-center justify-between gap-3 border-b border-foreground px-4 py-2.5 font-mono text-[10.5px] font-semibold tracking-[0.14em] uppercase">
                <span className="truncate text-muted-foreground">
                    {item.kind === 'app' ? 'App' : 'Plugin'} · {item.type}
                </span>
                <span
                    className={cn(
                        'inline-flex shrink-0 items-center gap-1 rounded-sm px-1.5 py-0.5',
                        built === null ? 'border border-foreground' : 'bg-primary text-primary-foreground',
                    )}
                >
                    {built === null ? null : <Check className="h-3 w-3" aria-hidden="true" />}
                    {built ?? 'Open'}
                </span>
            </span>
            <span className="flex flex-1 flex-col px-4 pt-4 pb-4">
                <a
                    href={hrefOf(item)}
                    className="text-lg leading-snug font-semibold tracking-tight after:absolute after:inset-0 after:rounded-md focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-ring"
                >
                    {item.name}
                </a>
                <span className="mt-2 flex-1 text-sm leading-6 text-muted-foreground">{item.text}</span>
                {item.price === undefined ? null : (
                    <span className="mt-3 font-mono text-[11px] tracking-[0.1em] text-muted-foreground uppercase">
                        Would pay <span className="font-semibold text-foreground normal-case tracking-normal">{item.price}</span>
                    </span>
                )}
            </span>
            <span className="flex items-center justify-between gap-3 border-t border-dashed border-foreground/40 px-4 py-3">
                <span className="inline-flex items-center gap-1.5 border-b-2 border-primary pb-0.5 text-sm font-semibold group-hover:border-foreground">
                    {built === null ? 'Take it' : 'See it'}
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </span>
                <span className="relative z-10 flex items-center gap-2">
                    {builders > 0 ? (
                        <span className="font-mono text-[11px] tracking-[0.08em] text-muted-foreground uppercase tabular-nums">
                            {builders === 1 ? '1 building' : `${String(builders)} building`}
                        </span>
                    ) : null}
                    <VoteButton slug={item.slug} votes={votes} voted={voted} />
                </span>
            </span>
        </article>
    );
}

const pill = (on: boolean): string =>
    cn(
        'shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition-colors',
        on ? 'border-foreground bg-foreground text-background' : 'border-border bg-card text-muted-foreground hover:border-foreground/30 hover:text-foreground',
    );

/** /requests: every app and plugin people asked for, to search and to take. req.myhomet.com opens it. */
export default function RequestsPage({ honeypot }: { honeypot: Honeypot | null }): ReactElement {
    const feed = useRequestsFeed();
    const ALL = useMemo(() => [...CURATED, ...feed.items], [feed.items]);
    const voted = useMemo(() => new Set(feed.voted), [feed.voted]);
    const [asking, setAsking] = useState(false);
    const [sort, setSort] = useState<string>('list');
    const [side, setSide] = useState<string>('pros');
    const [kind, setKind] = useState<string>(EVERY);
    const [cat, setCat] = useState<string>(EVERY);
    const [query, setQuery] = useState('');
    const [limit, setLimit] = useState(PAGE);

    const onSide = useMemo(() => ALL.filter((item) => item.side === side), [ALL, side]);
    // The categories of this side, biggest first, with how many requests each holds.
    const cats = useMemo(() => {
        const counts = new Map<string, number>();
        for (const item of onSide) for (const name of item.cats) counts.set(name, (counts.get(name) ?? 0) + 1);
        return [...counts.entries()].sort((a, b) => b[1] - a[1]);
    }, [onSide]);

    const words = query.trim().toLowerCase();
    const shown = useMemo(() => {
        const matching = onSide.filter(
            (item) =>
                (kind === EVERY || item.kind === kind) &&
                (cat === EVERY || item.cats.includes(cat)) &&
                (words === '' || `${item.name} ${item.text} ${item.type} ${item.cats.join(' ')}`.toLowerCase().includes(words)),
        );
        // Most wanted keeps the list's own order between requests with the same votes.
        return sort === 'wanted' ? [...matching].sort((a, b) => (feed.votes[b.slug] ?? 0) - (feed.votes[a.slug] ?? 0)) : matching;
    }, [onSide, kind, cat, words, sort, feed.votes]);
    const open = ALL.filter((item) => item.state === 'open').length;
    const reset = (): void => {
        setLimit(PAGE);
    };

    return (
        <div className="relative min-h-screen overflow-x-clip bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-foreground focus:px-4 focus:py-2 focus:text-background"
            >
                Skip to content
            </a>
            <GlassNavbar />
            <main id="main">
                <section className="pt-32 pb-10 sm:pt-40" aria-labelledby="requests-title">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">Requested apps and plugins</p>
                        <h1
                            id="requests-title"
                            className="mt-5 max-w-4xl text-[2rem] leading-[1.05] font-bold tracking-[-0.035em] uppercase sm:text-5xl lg:text-[3.4rem]"
                        >
                            {String(ALL.length)} tools people asked for.{' '}
                            <span className="underline decoration-primary decoration-[0.16em] underline-offset-[0.14em]">Pick one and build it.</span>
                        </h1>
                        <p className="mt-6 max-w-2xl text-lg leading-8 text-muted-foreground">
                            Each one came from pros and customers telling us what they need. {String(open)} are open: take one, build
                            it on the Business API, and you keep 85% of every sale.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <a
                                href="/developers"
                                className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform hover:-translate-y-0.5"
                            >
                                How building works
                                <ArrowRight className="h-4 w-4" aria-hidden="true" />
                            </a>
                            <button
                                type="button"
                                onClick={() => {
                                    setAsking(true);
                                }}
                                className="inline-flex min-h-12 items-center justify-center rounded-full border border-border bg-background px-6 text-sm font-semibold transition-colors hover:border-foreground/30"
                            >
                                Request one that is missing
                            </button>
                        </div>
                    </div>
                </section>

                <section className="pb-24" aria-labelledby="requests-list">
                    <h2 id="requests-list" className="sr-only">
                        Browse the requests
                    </h2>
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div role="group" aria-label="Who it is for" className="inline-flex rounded-full border border-border bg-muted/70 p-1">
                            {SIDES.map((option) => (
                                <button
                                    key={option.key}
                                    type="button"
                                    aria-pressed={side === option.key}
                                    onClick={() => {
                                        setSide(option.key);
                                        setCat(EVERY);
                                        reset();
                                    }}
                                    className={cn(
                                        'rounded-full px-5 py-2 text-sm font-semibold transition-colors',
                                        side === option.key
                                            ? 'bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)]'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {option.label}
                                </button>
                            ))}
                        </div>
                        <p className="mt-3 text-sm text-muted-foreground">{SIDES.find((option) => option.key === side)?.text}</p>
                    </div>

                    <div className="z-20 mt-6 border-y border-border bg-background/85 backdrop-blur supports-[backdrop-filter]:bg-background/70 md:sticky md:top-16">
                        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center lg:px-8">
                            <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 md:pb-0" role="group" aria-label="Apps or plugins">
                                {KINDS.map((option) => (
                                    <button
                                        key={option.key}
                                        type="button"
                                        aria-pressed={kind === option.key}
                                        onClick={() => {
                                            setKind(option.key);
                                            reset();
                                        }}
                                        className={pill(kind === option.key)}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                                <span className="mx-1 w-px shrink-0 self-stretch bg-border" aria-hidden="true" />
                                {SORTS.map((option) => (
                                    <button
                                        key={option.key}
                                        type="button"
                                        aria-pressed={sort === option.key}
                                        onClick={() => {
                                            setSort(option.key);
                                            reset();
                                        }}
                                        className={pill(sort === option.key)}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                            <label className="relative md:ml-auto md:w-80">
                                <span className="sr-only">Search the requests</span>
                                <Search className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                <input
                                    type="search"
                                    value={query}
                                    onChange={(event) => {
                                        setQuery(event.target.value);
                                        reset();
                                    }}
                                    placeholder="Search the requests"
                                    className="w-full rounded-full border border-border bg-card py-2.5 pr-4 pl-10 text-sm outline-none placeholder:text-muted-foreground focus:border-foreground/40 focus:ring-2 focus:ring-foreground/10"
                                />
                            </label>
                        </div>
                    </div>

                    <div className="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
                        <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0" role="group" aria-label="Categories">
                            {[[EVERY, onSide.length] as const, ...cats].map(([name, count]) => (
                                <button
                                    key={name}
                                    type="button"
                                    aria-pressed={cat === name}
                                    onClick={() => {
                                        setCat(name);
                                        reset();
                                    }}
                                    className={cn(
                                        'shrink-0 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors',
                                        cat === name
                                            ? 'border-foreground bg-foreground text-background'
                                            : 'border-border bg-card text-muted-foreground hover:border-foreground/30 hover:text-foreground',
                                    )}
                                >
                                    {name} <span className="tabular-nums opacity-70">{String(count)}</span>
                                </button>
                            ))}
                        </div>

                        <p className="mt-8 text-sm text-muted-foreground tabular-nums" aria-live="polite">
                            {shown.length === 1 ? '1 request' : `${String(shown.length)} requests`}
                        </p>
                        {shown.length === 0 ? (
                            <div className="mt-4 rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                                <p className="font-semibold">Nothing matches &ldquo;{query}&rdquo;.</p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Try another word, or{' '}
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setAsking(true);
                                        }}
                                        className="font-semibold text-foreground underline-offset-4 hover:underline"
                                    >
                                        ask for it
                                    </button>
                                    .
                                </p>
                            </div>
                        ) : (
                            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                {shown.slice(0, limit).map((item) => (
                                    <RequestCard key={item.slug} item={item} votes={feed.votes[item.slug] ?? 0} voted={voted.has(item.slug)} builders={feed.builders[item.slug] ?? 0} />
                                ))}
                            </div>
                        )}
                        {shown.length > limit ? (
                            <div className="mt-10 text-center">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setLimit(limit + PAGE);
                                    }}
                                    className="inline-flex min-h-12 items-center justify-center rounded-full border border-border bg-background px-6 text-sm font-semibold transition-colors hover:border-foreground/30"
                                >
                                    Show {String(Math.min(PAGE, shown.length - limit))} more
                                </button>
                            </div>
                        ) : null}
                    </div>
                </section>
            </main>
            <RequestDialog open={asking} onOpenChange={setAsking} honeypot={honeypot} side={side} categories={cats.map(([name]) => name)} />
            <FooterExtended />
        </div>
    );
}
