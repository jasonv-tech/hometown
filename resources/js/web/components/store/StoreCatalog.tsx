import type { ReactElement } from 'react';
import { useEffect, useMemo, useState } from 'react';
import { ArrowRight, Check, Globe, Plus, Search, Smartphone, Star } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Reveal } from '@/components/shared/Reveal';
import type { StorePlugin, WebappAudience } from './types';
import { iconOf } from '@/components/shared/pluginIcons';
import { actionOf, hrefOf, portalStore, priceOf, priceParts, releaseDate } from './types';

const ALL = 'All';

type Side = 'pro' | 'webapp';

interface SideTab {
    key: Side;
    label: string;
    icon: typeof Smartphone;
    note: string;
}

const SIDES: readonly [SideTab, ...SideTab[]] = [
    { key: 'pro', label: 'Contractor Apps', icon: Smartphone, note: 'Tools for the Hometown iPhone and Android app, and the pro web app.' },
    { key: 'webapp', label: 'Webapp Plugins', icon: Globe, note: 'Tools for homeowners, landlords, realtors and investors, in the Hometown web app.' },
];

/** The side in the address, so a link can open the store on either one: /store?side=webapp. */
function sideFromUrl(): Side {
    return typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('side') === 'webapp' ? 'webapp' : 'pro';
}

/** Contractor Apps or Webapp Plugins: the two sides of Hometown a plugin can serve. */
function SideSwitch({ side, onChange }: { side: Side; onChange: (side: Side) => void }): ReactElement {
    const current = SIDES.find((s) => s.key === side) ?? SIDES[0];
    return (
        <div className="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-2 sm:flex-row sm:items-center sm:justify-between sm:pr-5">
                <div role="tablist" aria-label="Store side" className="grid grid-cols-2 gap-1 rounded-xl bg-muted/70 p-1 sm:inline-grid">
                    {SIDES.map(({ key, label, icon: Icon }) => (
                        <button
                            key={key}
                            type="button"
                            role="tab"
                            aria-selected={side === key}
                            onClick={() => {
                                onChange(key);
                            }}
                            className={cn(
                                'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition-colors duration-200',
                                'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                                side === key
                                    ? 'bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)]'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            <Icon className="h-4 w-4" aria-hidden="true" />
                            {label}
                        </button>
                    ))}
                </div>
                <p className="px-2 text-sm text-muted-foreground sm:px-0 sm:text-right">{current.note}</p>
            </div>
        </div>
    );
}

/** The stars a card shows, or "New" until enough pros rated it. */
function Rating({ rating }: { rating: StorePlugin['rating'] }): ReactElement {
    if (rating === null) {
        return <span className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground">New</span>;
    }
    return (
        <span className="inline-flex items-center gap-1 text-sm font-semibold tabular-nums" aria-label={`Rated ${String(rating.average)} out of 5 by ${String(rating.count)} pros`}>
            <Star className="h-4 w-4 fill-primary text-primary" aria-hidden="true" />
            {rating.average.toFixed(1)}
            <span className="font-normal text-muted-foreground">({rating.count})</span>
        </span>
    );
}

/**
 * One app or plugin, laid out for a pro who is not a computer person: the icon, when it came out and its stars on top;
 * what it does; the price, big; and at the bottom who built it and the one button that gets it.
 */
function PluginCard({ plugin, index }: { plugin: StorePlugin; index: number }): ReactElement {
    const Icon = iconOf(plugin.slug);
    const price = priceParts(plugin);
    const href = hrefOf(plugin);
    const released = releaseDate(plugin.published_at);
    return (
        <article
            className="rise-in group relative flex flex-col rounded-2xl border border-border bg-card p-6 transition duration-300 hover:-translate-y-1 hover:border-foreground/20 hover:shadow-[0_24px_48px_-24px_rgba(0,0,0,0.25)]"
            style={{ animationDelay: `${String(index * 60)}ms` }}
        >
            <div className="flex items-start justify-between gap-4">
                <span className="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-primary transition-colors group-hover:bg-foreground group-hover:[&>svg]:text-primary">
                    <Icon className="h-7 w-7 text-foreground" aria-hidden="true" />
                </span>
                <div className="flex flex-col items-end gap-1.5 text-right">
                    {released !== null ? (
                        <span className="text-[11px] font-semibold tracking-[0.12em] text-muted-foreground uppercase tabular-nums">
                            {released}
                        </span>
                    ) : null}
                    <Rating rating={plugin.rating} />
                </div>
            </div>
            <h3 className="mt-5 text-xl font-semibold tracking-tight">
                <a href={href} className="after:absolute after:inset-0 after:rounded-2xl focus-visible:outline-none">
                    {plugin.name}
                </a>
            </h3>
            <p className="mt-2 flex-1 text-base leading-7 text-muted-foreground">{plugin.tagline}</p>
            <p className="mt-4 text-xs font-medium text-muted-foreground">
                {plugin.category} · Works in the app and on the web
            </p>
            <div className="mt-5 border-t border-border pt-5">
                <p className="flex items-baseline gap-2">
                    <span className="text-3xl font-bold tracking-tight tabular-nums">{price.big}</span>
                    <span className="text-sm font-medium text-muted-foreground">{price.small}</span>
                </p>
            </div>
            <div className="mt-5 flex items-center justify-between gap-4">
                <p className="min-w-0 text-sm">
                    <span className="block text-xs text-muted-foreground">Built by</span>
                    <span className="block truncate font-semibold">{plugin.developer}</span>
                </p>
                <a
                    href={href}
                    className="relative z-10 inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full bg-primary px-5 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform group-hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                >
                    {actionOf(plugin)}
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </a>
            </div>
        </article>
    );
}

/** The open seat on the shelf: where a developer's plugin goes. */
function YourPlugin({ index }: { index: number }): ReactElement {
    return (
        <a
            href="/developers"
            className="rise-in group flex flex-col justify-between rounded-2xl border border-dashed border-foreground/20 p-6 transition duration-300 hover:-translate-y-1 hover:border-foreground/40 hover:bg-card"
            style={{ animationDelay: `${String(index * 60)}ms` }}
        >
            <span className="inline-flex h-14 w-14 items-center justify-center rounded-2xl border border-dashed border-foreground/25">
                <Plus className="h-7 w-7 text-muted-foreground" aria-hidden="true" />
            </span>
            <span>
                <span className="mt-6 block text-xl font-semibold tracking-tight">Your plugin here</span>
                <span className="mt-2 block text-base leading-7 text-muted-foreground">
                    Build one great plugin and keep 85% of every sale.
                </span>
            </span>
            <span className="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold">
                Start building
                <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" aria-hidden="true" />
            </span>
        </a>
    );
}

/** The add-on that does the most for a pro, set apart: Photo Estimate AI while it is the only paid one. */
function Featured({ plugin }: { plugin: StorePlugin }): ReactElement {
    const points = [
        'A low and a high price from one photo of the job',
        'Priced by the same engine as your quotes',
        plugin.credits > 0 ? `About ${String(Math.floor(plugin.credits / 25))} photo estimates a month` : 'No limit on photos',
    ];
    return (
        <Reveal>
            <div className="grid grid-cols-1 overflow-hidden rounded-3xl border border-border bg-card lg:grid-cols-[1.1fr_1fr]">
                <div className="p-8 sm:p-12">
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <p className="inline-flex items-center gap-2 text-[11px] font-semibold tracking-[0.16em] text-muted-foreground uppercase">
                            <span className="h-1.5 w-1.5 rounded-full bg-primary" aria-hidden="true" />
                            Featured add-on
                        </p>
                        <Rating rating={plugin.rating} />
                    </div>
                    <h3 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{plugin.name}</h3>
                    <p className="mt-3 max-w-md text-base leading-7 text-muted-foreground">{plugin.tagline}</p>
                    <ul className="mt-8 space-y-3">
                        {points.map((point) => (
                            <li key={point} className="flex items-start gap-3 text-base">
                                <span className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary">
                                    <Check className="h-3 w-3 text-foreground" aria-hidden="true" />
                                </span>
                                {point}
                            </li>
                        ))}
                    </ul>
                    <div className="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
                        <p className="text-3xl font-bold tracking-tight tabular-nums">{priceOf(plugin)}</p>
                        <a
                            href={portalStore(plugin.slug)}
                            className="inline-flex min-h-11 items-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform hover:-translate-y-0.5"
                        >
                            {actionOf(plugin)}
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </a>
                    </div>
                    <p className="mt-4 text-sm text-muted-foreground">Already part of the Pro and Workforce plans, with no limit.</p>
                </div>
                <div className="relative flex items-end justify-center overflow-hidden border-t border-border bg-muted/40 px-8 pt-12 lg:border-t-0 lg:border-l">
                    <div className="w-full max-w-[18rem] translate-y-6 overflow-hidden rounded-t-[2.25rem] border-[10px] border-b-0 border-zinc-900 bg-zinc-900 shadow-[0_30px_60px_-30px_rgba(0,0,0,0.5)]">
                        <img
                            src="/images/app-screens/22_pro_estimate.webp"
                            alt="A photo estimate in the Hometown app: labor, materials and a price range of $479 to $612."
                            width={1080}
                            height={2400}
                            loading="lazy"
                            decoding="async"
                            className="block aspect-[9/14] w-full rounded-t-[1.6rem] object-cover object-top"
                        />
                    </div>
                </div>
            </div>
        </Reveal>
    );
}

/**
 * The webapp side: the people who hire pros, and the plugins each of them asked for. Nothing here is built yet, so
 * every plugin is shown as requested, with the way for a developer to take it.
 */
function WebappSide({ audiences }: { audiences: WebappAudience[] }): ReactElement {
    return (
        <div className="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 className="text-2xl font-semibold tracking-tight sm:text-3xl">Webapp plugins</h2>
                    <p className="mt-2 max-w-2xl text-base text-muted-foreground">
                        The first ones are being requested now. Each one below is open for a developer to build, and it
                        reaches everyone who uses Hometown to hire a pro.
                    </p>
                </div>
                <a
                    href="/developers#webapp"
                    className="inline-flex min-h-11 items-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform hover:-translate-y-0.5"
                >
                    Build for the webapp
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </a>
            </div>
            <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2">
                {audiences.map((side, i) => (
                    <article
                        key={side.audience}
                        className="rise-in flex flex-col rounded-2xl border border-border bg-card p-6"
                        style={{ animationDelay: `${String(i * 70)}ms` }}
                    >
                        <h3 className="text-xl font-semibold tracking-tight">{side.audience}</h3>
                        <p className="mt-2 text-base leading-7 text-muted-foreground">{side.text}</p>
                        <ul className="mt-5 flex-1 space-y-2">
                            {side.ideas.map((idea) => (
                                <li key={idea} className="flex items-center justify-between gap-3 rounded-xl border border-dashed border-foreground/20 px-4 py-3">
                                    <span className="font-semibold">{idea}</span>
                                    <span className="shrink-0 rounded-full bg-muted px-2.5 py-0.5 text-[11px] font-semibold text-muted-foreground">
                                        Requested
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <a
                            href={`/contact?subject=${encodeURIComponent(`Developer program: I want to build for ${side.audience.toLowerCase()}`)}`}
                            className="mt-5 inline-flex items-center gap-1.5 self-start text-sm font-semibold"
                        >
                            I want to build one
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </a>
                    </article>
                ))}
            </div>
        </div>
    );
}

/** Every app and plugin on sale, by shelf and search, on the side of Hometown the visitor picked. */
export function StoreCatalog({
    plugins,
    featured,
    webapp,
    query,
    onSearch,
}: {
    plugins: StorePlugin[];
    featured: StorePlugin | null;
    webapp: WebappAudience[];
    query: string;
    onSearch: (query: string) => void;
}): ReactElement {
    const [side, setSide] = useState<Side>(sideFromUrl);
    const shelves = useMemo(() => [ALL, ...new Set(plugins.map((plugin) => plugin.category))], [plugins]);
    const [shelf, setShelf] = useState(ALL);
    const words = query.trim().toLowerCase();
    const shown = plugins.filter(
        (plugin) =>
            (shelf === ALL || plugin.category === shelf) &&
            (words === '' || `${plugin.name} ${plugin.tagline} ${plugin.category}`.toLowerCase().includes(words)),
    );
    const browsing = shelf === ALL && words === '';
    const listed = browsing && featured !== null ? shown.filter((plugin) => plugin.slug !== featured.slug) : shown;

    // A search from the hero always lands on the pros' shelf, where the add-ons are.
    useEffect(() => {
        if (words !== '') setSide('pro');
    }, [words]);

    const pick = (next: Side): void => {
        setSide(next);
        const url = new URL(window.location.href);
        if (next === 'webapp') url.searchParams.set('side', 'webapp');
        else url.searchParams.delete('side');
        window.history.replaceState(null, '', url);
    };

    return (
        <section id="catalog" className="scroll-mt-20 pb-24" aria-labelledby="catalog-title">
            <h2 id="catalog-title" className="sr-only">
                Browse the store
            </h2>
            <SideSwitch side={side} onChange={pick} />
            {side === 'webapp' ? (
                <WebappSide audiences={webapp} />
            ) : (
                <>
                    <div className="z-20 mt-6 border-y border-border bg-background/85 backdrop-blur supports-[backdrop-filter]:bg-background/70 md:sticky md:top-16">
                        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:px-6 md:flex-row md:items-center lg:px-8">
                            <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 md:pb-0" role="tablist" aria-label="Shelves">
                                {shelves.map((name) => (
                                    <button
                                        key={name}
                                        type="button"
                                        role="tab"
                                        aria-selected={shelf === name}
                                        onClick={() => {
                                            setShelf(name);
                                        }}
                                        className={cn(
                                            'shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition-colors',
                                            shelf === name
                                                ? 'border-foreground bg-foreground text-background'
                                                : 'border-border bg-card text-muted-foreground hover:border-foreground/30 hover:text-foreground',
                                        )}
                                    >
                                        {name}
                                    </button>
                                ))}
                            </div>
                            <label className="relative md:ml-auto md:w-72">
                                <span className="sr-only">Search apps and plugins</span>
                                <Search
                                    className="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <input
                                    type="search"
                                    value={query}
                                    onChange={(event) => {
                                        onSearch(event.target.value);
                                    }}
                                    placeholder="Search apps and plugins"
                                    className="w-full rounded-full border border-border bg-card py-2.5 pr-4 pl-10 text-sm outline-none placeholder:text-muted-foreground focus:border-foreground/40 focus:ring-2 focus:ring-foreground/10"
                                />
                            </label>
                        </div>
                    </div>
                    <div className="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
                        {browsing && featured !== null ? <Featured plugin={featured} /> : null}
                        <div className={cn('flex flex-wrap items-end justify-between gap-3', browsing && featured !== null ? 'mt-16' : '')}>
                            <div>
                                <h3 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                    {browsing ? 'Featured apps & plugins' : shelf === ALL ? 'Search results' : shelf}
                                </h3>
                                {browsing ? (
                                    <p className="mt-2 max-w-2xl text-base text-muted-foreground">
                                        Business-in-a-Box setups start a whole new line of work. Add-ons give the tools you
                                        already use one more job.
                                    </p>
                                ) : null}
                            </div>
                            <p className="text-sm text-muted-foreground tabular-nums" aria-live="polite">
                                {shown.length === 1 ? '1 app or plugin' : `${String(shown.length)} apps & plugins`}
                            </p>
                        </div>
                        {shown.length === 0 ? (
                            <div className="mt-6 rounded-2xl border border-dashed border-border px-6 py-16 text-center">
                                <p className="font-semibold">Nothing matches &ldquo;{query}&rdquo;.</p>
                                <p className="mt-1 text-sm text-muted-foreground">Try another word, or browse every shelf.</p>
                            </div>
                        ) : (
                            <div key={`${shelf}|${words}`} className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {listed.map((plugin, i) => (
                                    <PluginCard key={plugin.slug} plugin={plugin} index={i} />
                                ))}
                                {browsing ? <YourPlugin index={listed.length} /> : null}
                            </div>
                        )}
                    </div>
                </>
            )}
        </section>
    );
}
