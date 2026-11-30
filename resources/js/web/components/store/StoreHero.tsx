import type { ReactElement } from 'react';
import { ArrowRight, Repeat, Search, ShieldCheck, Smartphone } from 'lucide-react';
import type { StorePlugin } from './types';
import { iconOf } from '@/components/shared/pluginIcons';
import { portalStore, priceOf } from './types';

const PROMISES = [
    { icon: Smartphone, text: 'Same login on the web and in the app' },
    { icon: Repeat, text: 'Cancel a paid add-on any time' },
    { icon: ShieldCheck, text: 'Every add-on reviewed by Hometown' },
];

/** Words pros search for most; each one fills the search and opens the shelf. */
const POPULAR = ['Estimates', 'Business setup', 'Taxes', 'Reviews'];

interface SearchProps {
    query: string;
    onSearch: (query: string) => void;
}

/** Sends the visitor from the hero to the shelf with their words already in the search. */
function toCatalog(): void {
    document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/** The store's search, up where the visitor lands, with the add-ons pros turn on first right under it. */
function SearchTheStore({ plugins, query, onSearch }: SearchProps & { plugins: StorePlugin[] }): ReactElement {
    return (
        <div className="rise-in w-full rounded-3xl border border-border bg-card p-5 shadow-[0_30px_80px_-40px_rgba(0,0,0,0.35)] sm:p-6">
            <div className="flex items-baseline justify-between gap-4">
                <p className="text-[11px] font-semibold tracking-[0.16em] text-muted-foreground uppercase">Search the store</p>
                <p className="text-[11px] font-semibold tracking-[0.16em] text-muted-foreground uppercase tabular-nums">
                    {plugins.length} apps &amp; plugins
                </p>
            </div>
            <form
                className="relative mt-3"
                role="search"
                onSubmit={(event) => {
                    event.preventDefault();
                    toCatalog();
                }}
            >
                <label className="sr-only" htmlFor="store-search">
                    Search apps and plugins
                </label>
                <Search
                    className="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    id="store-search"
                    type="search"
                    value={query}
                    onChange={(event) => {
                        onSearch(event.target.value);
                    }}
                    placeholder="Find estimating, taxes, a new line of work…"
                    className="h-14 w-full rounded-2xl border border-border bg-background pr-4 pl-12 text-base outline-none placeholder:text-muted-foreground focus:border-foreground/40 focus:ring-2 focus:ring-foreground/10"
                />
            </form>
            <div className="mt-3 flex flex-wrap items-center gap-2">
                <span className="text-[11px] font-semibold tracking-[0.14em] text-muted-foreground uppercase">Popular</span>
                {POPULAR.map((word) => (
                    <button
                        key={word}
                        type="button"
                        onClick={() => {
                            onSearch(word);
                            toCatalog();
                        }}
                        className="rounded-full border border-border px-3 py-1 text-xs font-semibold transition-colors hover:border-foreground/30 hover:bg-muted"
                    >
                        {word}
                    </button>
                ))}
            </div>
            <ul className="mt-5 divide-y divide-border border-t border-border">
                {plugins.slice(0, 3).map((plugin, i) => {
                    const Icon = iconOf(plugin.slug);
                    return (
                        <li key={plugin.slug} className="rise-in" style={{ animationDelay: `${String(250 + i * 120)}ms` }}>
                            <a href={portalStore(plugin.slug)} className="group flex items-center gap-4 py-3.5">
                                <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary transition-colors group-hover:bg-foreground group-hover:[&>svg]:text-primary">
                                    <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-sm font-semibold">{plugin.name}</span>
                                    <span className="block truncate text-xs text-muted-foreground">{plugin.tagline}</span>
                                </span>
                                <span className="shrink-0 text-sm font-semibold tabular-nums">{priceOf(plugin)}</span>
                            </a>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

/**
 * The top of the store, in the owner's words from the store mockup: what Hometown is for the self-employed, then the
 * search, so the first thing a pro can do is find a tool.
 */
export function StoreHero({ plugins, query, onSearch }: SearchProps & { plugins: StorePlugin[] }): ReactElement {
    return (
        <section className="relative border-b border-border pt-28 pb-16 sm:pt-36 sm:pb-24">
            <div className="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-[1.25fr_1fr] lg:gap-14 lg:px-8">
                <div>
                    <h1 className="text-[2.15rem] leading-[1.06] font-bold tracking-[-0.035em] uppercase sm:text-[3.25rem] xl:text-[3.6rem]">
                        <span className="block">The open-source</span>
                        <span className="block sm:whitespace-nowrap">operating system for</span>
                        <span className="block underline decoration-primary decoration-[0.16em] underline-offset-[0.14em]">
                            self-employment.
                        </span>
                    </h1>
                    <p className="mt-7 max-w-xl text-lg leading-8 text-muted-foreground">
                        Community-built plugins for people turning their physical skills into a business. Find something
                        useful, add it to the Hometown Smartphone or Web App, and start making the money you deserve.
                    </p>
                    <div className="mt-9 flex flex-wrap items-center gap-3">
                        <a
                            href="#catalog"
                            className="inline-flex items-center gap-2 rounded-full bg-primary px-7 py-3.5 text-sm font-semibold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_10px_30px_-14px_var(--primary)] transition-transform hover:-translate-y-0.5"
                        >
                            Browse the store
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </a>
                        <a
                            href={portalStore()}
                            className="inline-flex items-center gap-2 rounded-full border border-border bg-card px-7 py-3.5 text-sm font-semibold transition-colors hover:border-foreground/30"
                        >
                            Open it in your account
                        </a>
                    </div>
                    <ul className="mt-10 grid gap-3 sm:grid-cols-3">
                        {PROMISES.map(({ icon: Icon, text }) => (
                            <li key={text} className="flex items-start gap-2.5 text-sm text-muted-foreground">
                                <Icon className="mt-0.5 h-4 w-4 shrink-0 text-foreground" aria-hidden="true" />
                                {text}
                            </li>
                        ))}
                    </ul>
                </div>
                <SearchTheStore plugins={plugins} query={query} onSearch={onSearch} />
            </div>
        </section>
    );
}
