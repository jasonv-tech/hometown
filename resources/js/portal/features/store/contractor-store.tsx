import React, { useMemo, useState } from 'react';
import { CheckCircle2, Gift, Layers, Search } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Card } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { iconOf } from '@/components/shared/pluginIcons';
import { cn } from '@/lib/utils';
import type { User } from '@/types/user';
import { PluginActions, PluginState } from './plugin-actions';
import { RatingSummary } from './plugin-rating';
import type { PluginCard } from './store-types';
import { releaseDate } from './store-types';

const ALL = 'All';

/** One add-on in the store: its mark, where it stands for this pro, and what turns it on. */
function StoreCard({ card, onChanged }: { card: PluginCard; onChanged: (installed: boolean) => void }): React.ReactElement {
    const Icon = iconOf(card.slug);
    return (
        <Card className="group relative flex flex-col p-5 transition duration-300 hover:-translate-y-0.5 hover:shadow-[var(--surface-highlight),var(--shadow-tile-hover)]">
            <div className="flex items-start justify-between gap-3">
                <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-primary/20">
                    <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                </span>
                <PluginState card={card} />
            </div>
            <a
                href={`/portal/contractor/store/${card.slug}`}
                className="mt-5 text-base font-semibold tracking-tight after:absolute after:inset-0 hover:underline focus-visible:outline-none"
            >
                {card.name}
            </a>
            <p className="mt-1 flex-1 text-sm leading-6 text-muted-foreground">{card.tagline}</p>
            <div className="mt-4 flex items-center justify-between gap-3 text-xs text-muted-foreground">
                <span className="min-w-0 truncate">
                    By <span className="font-semibold text-foreground">{card.developer}</span>
                    {releaseDate(card.published_at) === null ? '' : ` · ${releaseDate(card.published_at) ?? ''}`}
                </span>
                <RatingSummary rating={card.rating} />
            </div>
            <div className="relative z-10 mt-4 border-t border-border pt-4">
                <PluginActions card={card} onChanged={onChanged} />
            </div>
        </Card>
    );
}

/** A number at the top of the store: what is on, what is free, what the plan already gives. */
function Tally({ icon: Icon, label, value }: { icon: typeof Layers; label: string; value: number }): React.ReactElement {
    return (
        <Card className="flex flex-row items-center gap-4 p-4">
            <span className="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-muted">
                <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
            </span>
            <span>
                <span className="block text-2xl font-semibold tabular-nums">{value}</span>
                <span className="block text-xs text-muted-foreground">{label}</span>
            </span>
        </Card>
    );
}

/** The store inside the portal: every add-on Hometown serves, by shelf, with search. */
export default function ContractorStore({ user, plugins }: { user: User | null; plugins: PluginCard[] }): React.ReactElement {
    const [cards, setCards] = useState(plugins);
    const [shelf, setShelf] = useState(ALL);
    const [query, setQuery] = useState('');
    const shelves = useMemo(() => [ALL, ...new Set(plugins.map((c) => c.category ?? 'Other'))], [plugins]);
    const words = query.trim().toLowerCase();
    const shown = cards.filter(
        (c) =>
            (shelf === ALL || (c.category ?? 'Other') === shelf) &&
            (words === '' || `${c.name} ${c.tagline}`.toLowerCase().includes(words)),
    );
    const changed = (slug: string, installed: boolean): void => {
        setCards((all) => all.map((c) => (c.slug === slug ? { ...c, installed } : c)));
    };

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-store"
            title="Store"
            subtitle="Add-ons for your business. Turn one on and it shows up on the web and in the app."
        >
            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <Tally icon={CheckCircle2} label="On for your business" value={cards.filter((c) => c.installed).length} />
                    <Tally icon={Gift} label="Free add-ons" value={cards.filter((c) => c.pricing_model === 'free').length} />
                    <Tally icon={Layers} label="Included in your plan" value={cards.filter((c) => c.included).length} />
                </div>

                <div className="flex flex-col gap-3 md:flex-row md:items-center">
                    <div className="-mx-1 flex gap-2 overflow-x-auto px-1" role="tablist" aria-label="Shelves">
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
                                    'shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors',
                                    shelf === name
                                        ? 'border-foreground bg-foreground text-background'
                                        : 'border-border bg-card text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {name}
                            </button>
                        ))}
                    </div>
                    <label className="relative md:ml-auto md:w-64">
                        <span className="sr-only">Search add-ons</span>
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => {
                                setQuery(e.target.value);
                            }}
                            placeholder="Search add-ons"
                            className="h-9 w-full rounded-lg border border-input bg-card pr-3 pl-9 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                    </label>
                </div>

                {shown.length === 0 ? (
                    <EmptyState
                        title={cards.length === 0 ? 'No add-ons yet' : 'Nothing matches'}
                        description={cards.length === 0 ? 'Add-ons appear here as they reach the store.' : 'Try another word or shelf.'}
                    />
                ) : (
                    <div key={`${shelf}|${words}`} className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3 min-[1900px]:grid-cols-4">
                        {shown.map((card, i) => (
                            <div key={card.slug} className="rise-in relative h-full [&>*]:h-full" style={{ animationDelay: `${String(i * 50)}ms` }}>
                                <StoreCard
                                    card={card}
                                    onChanged={(installed) => {
                                        changed(card.slug, installed);
                                    }}
                                />
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </PageShell>
    );
}
