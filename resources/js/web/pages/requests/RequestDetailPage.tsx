import type { ReactElement } from 'react';
import { useCallback, useState } from 'react';
import { ArrowLeft, ArrowRight, Check, Code2 } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { portalStore } from '@/web/components/store/types';
import type { Honeypot } from '@/web/components/contact/ContactForm';
import { BUILT, BuildForm, isBuilt, requestUrl, useRequestsFeed, VoteButton, type RequestedPlugin } from './requestsShared';

/** What PluginRequestsController::show hands the page. */
export interface RequestDetailData {
    item: RequestedPlugin;
    votes: number;
    builders: number;
    related: RequestedPlugin[];
}

const SIDE = { pros: 'For pros', web: 'For customers' } as const;

/** /requests/{slug}: one request, how many want it, and the form to take it. */
export default function RequestDetailPage({ data, honeypot }: { data: RequestDetailData; honeypot: Honeypot | null }): ReactElement {
    const { item, related } = data;
    const feed = useRequestsFeed();
    const [builders, setBuilders] = useState(data.builders);
    const built = isBuilt(item.state) ? BUILT[item.state] : null;
    const onSent = useCallback(() => {
        setBuilders((count) => count + 1);
    }, []);

    return (
        <div className="relative min-h-screen overflow-x-clip bg-background text-foreground">
            <GlassNavbar />
            <main id="main" className="mx-auto max-w-7xl px-4 pt-32 pb-24 sm:px-6 sm:pt-40 lg:px-8">
                <a href="/requests" className="inline-flex items-center gap-1.5 text-sm font-semibold text-muted-foreground hover:text-foreground">
                    <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                    All requests
                </a>

                <div className="mt-8 grid gap-12 lg:grid-cols-[1fr_420px]">
                    <section aria-labelledby="request-title">
                        <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                            {item.kind === 'app' ? 'App' : 'Plugin'} · {item.type} · {SIDE[item.side as keyof typeof SIDE] ?? 'For pros'}
                        </p>
                        <h1 id="request-title" className="mt-4 text-[2rem] leading-[1.05] font-bold tracking-[-0.035em] uppercase sm:text-5xl">
                            {item.name}
                        </h1>
                        <p className="mt-6 max-w-2xl text-lg leading-8 text-muted-foreground">{item.text}</p>
                        <div className="mt-6 flex flex-wrap gap-2">
                            {item.cats.map((cat) => (
                                <span key={cat} className="rounded-full border border-border px-3 py-1 text-xs font-medium text-muted-foreground">
                                    {cat}
                                </span>
                            ))}
                        </div>
                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <VoteButton slug={item.slug} votes={feed.votes[item.slug] ?? data.votes} voted={feed.voted.includes(item.slug)} size="lg" />
                            {built === null ? (
                                <span className="text-sm text-muted-foreground">
                                    {builders === 0
                                        ? 'Nobody is building it yet.'
                                        : builders === 1
                                          ? '1 developer said they will build it.'
                                          : `${String(builders)} developers said they will build it.`}
                                </span>
                            ) : (
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1 text-sm font-semibold">
                                    <Check className="h-4 w-4" aria-hidden="true" />
                                    {built}
                                </span>
                            )}
                        </div>
                        {item.price === undefined ? null : (
                            <p className="mt-6 text-sm text-muted-foreground">
                                The people who asked for it would pay: <span className="font-semibold text-foreground">{item.price}</span>
                            </p>
                        )}
                    </section>

                    <aside aria-labelledby="build-title" className="h-fit rounded-3xl border border-border bg-card p-6 sm:p-8">
                        {built === null ? (
                            <>
                                <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-primary">
                                    <Code2 className="h-5 w-5" aria-hidden="true" />
                                </span>
                                <h2 id="build-title" className="mt-4 text-xl font-bold">
                                    Build it
                                </h2>
                                <p className="mt-2 mb-6 text-sm leading-6 text-muted-foreground">
                                    Build it on the Business API and sell it in the Hometown store. You keep 85% of every sale.
                                </p>
                                <BuildForm slug={item.slug} honeypot={honeypot} onSent={onSent} />
                                <a href="/developers" className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold">
                                    How building works
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                            </>
                        ) : (
                            <>
                                <h2 id="build-title" className="text-xl font-bold">
                                    Already on Hometown
                                </h2>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">Pros can use it now.</p>
                                <a
                                    href={item.state === 'store' && item.store !== undefined ? portalStore(item.store) : '/store'}
                                    className="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground"
                                >
                                    See it in the store
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                            </>
                        )}
                    </aside>
                </div>

                {related.length === 0 ? null : (
                    <section aria-labelledby="related-title" className="mt-20">
                        <h2 id="related-title" className="text-sm font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                            More requests like this
                        </h2>
                        <div className="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {related.map((other) => (
                                <a
                                    key={other.slug}
                                    href={requestUrl(other.slug)}
                                    className="flex h-full flex-col rounded-2xl border border-border bg-card p-5 transition hover:border-foreground/30"
                                >
                                    <span className="font-semibold">{other.name}</span>
                                    <span className="mt-2 flex-1 text-sm leading-6 text-muted-foreground">{other.text}</span>
                                </a>
                            ))}
                        </div>
                    </section>
                )}
            </main>
            <FooterExtended />
        </div>
    );
}
