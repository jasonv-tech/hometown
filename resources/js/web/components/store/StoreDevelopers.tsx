import type { ReactElement } from 'react';
import { ArrowRight, ArrowUpRight, Code2, Eye, Plus, Rocket, Send, TestTube2 } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';
import { portalStore } from './types';

export const DEVELOPER_DOCS = 'https://developers.wfskills.com';
// The program takes invited developers until it opens to everyone (config platform.developers).
const DEVELOPER_INVITE = '/contact?subject=Developer%20program%20invite';
const DEVELOPER_SIGNUP = '/signup?account_type=developer';

/** Where "Start building" goes: the sign-up once the program is open, the invite request until then. */
export const startBuilding = (open: boolean): string => (open ? DEVELOPER_SIGNUP : DEVELOPER_INVITE);

const FLOW = [
    { icon: Code2, title: 'Build', text: 'On the Business API: customers, jobs, calendar, messages and reviews.' },
    { icon: TestTube2, title: 'Test', text: 'In a sandbox account with sample data, never a real pro’s.' },
    { icon: Send, title: 'Submit', text: 'Your manifest, your price, and what your plugin can reach.' },
    { icon: Eye, title: 'Review', text: 'Our team checks it the way a pro would use it.' },
    { icon: Rocket, title: 'Publish', text: 'It reaches the store, and you keep 85% of every sale.' },
];

/**
 * The developer program's front door, in the owner's words from the store mockup: why to build, and the three ways in.
 * The store and /developers both open with it.
 */
export function DeveloperHero({
    open,
    requested,
    partners,
    as = 'h2',
}: {
    open: boolean;
    /** Where the open ideas are on this page. */
    requested: string;
    /** Where the partnership concepts are. */
    partners: string;
    as?: 'h1' | 'h2';
}): ReactElement {
    const Heading = as;
    return (
        <section
            id="build"
            className={as === 'h1' ? 'scroll-mt-20 pt-32 pb-20 sm:pt-40 sm:pb-24' : 'scroll-mt-20 border-t border-border py-24 sm:py-28'}
            aria-labelledby="build-title"
        >
            <div className="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-[1.3fr_1fr] lg:gap-16 lg:px-8">
                <Reveal>
                    <p className="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                        <Code2 className="h-4 w-4 text-foreground" aria-hidden="true" />
                        Build a plugin
                    </p>
                    <Heading
                        id="build-title"
                        className="mt-5 text-[2rem] leading-[1.05] font-bold tracking-[-0.035em] uppercase sm:text-5xl lg:text-[3.4rem]"
                    >
                        Give someone the tools they need to become{' '}
                        <span className="underline decoration-primary decoration-[0.16em] underline-offset-[0.14em]">
                            self-employed.
                        </span>
                    </Heading>
                    <p className="mt-6 max-w-2xl text-lg leading-8 text-muted-foreground">
                        Hometown Workforce is an open-source business platform and universal services marketplace built
                        to help people turn their skills into independent businesses.
                    </p>
                </Reveal>
                <Reveal delay={120}>
                    <div className="rounded-3xl border border-border bg-card p-7 shadow-[0_30px_80px_-40px_rgba(0,0,0,0.35)] sm:p-8">
                        <p className="text-2xl font-semibold tracking-tight">Build one great plugin.</p>
                        <p className="mt-3 text-base leading-7 text-muted-foreground">
                            Help redistribute wealth to the working class by ensuring they own their work.
                        </p>
                        <div className="mt-7 grid gap-3">
                            <a
                                href={startBuilding(open)}
                                className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary px-6 text-sm font-bold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_10px_30px_-14px_var(--primary)] transition-transform hover:-translate-y-0.5"
                            >
                                Start building
                                <ArrowRight className="h-4 w-4" aria-hidden="true" />
                            </a>
                            <a
                                href={requested}
                                className="inline-flex min-h-12 items-center justify-center rounded-full border border-border bg-background px-6 text-sm font-semibold transition-colors hover:border-foreground/30"
                            >
                                Explore requested plugins
                            </a>
                            <a
                                href={partners}
                                className="inline-flex min-h-12 items-center justify-center rounded-full border border-border bg-background px-6 text-sm font-semibold transition-colors hover:border-foreground/30"
                            >
                                Explore partnership concepts
                            </a>
                        </div>
                        <p className="mt-5 text-center text-xs text-muted-foreground">
                            {open ? '' : 'Invite only for now, and we answer every request. '}
                            You keep 85% of every sale.{' '}
                            <a href={DEVELOPER_DOCS} className="font-semibold text-foreground underline-offset-4 hover:underline">
                                Read the docs
                                <ArrowUpRight className="ml-0.5 inline h-3 w-3" aria-hidden="true" />
                            </a>
                        </p>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}

/** From an idea to the store, in the five steps every plugin takes. */
export function HowPluginsShip(): ReactElement {
    return (
        <section className="py-24" aria-labelledby="ship-title">
            <div className="mx-auto grid max-w-7xl grid-cols-1 gap-14 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                <Reveal>
                    <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">From idea to store</p>
                    <h2 id="ship-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">
                        Five steps.
                        <span className="block text-muted-foreground">We handle billing, taxes and payouts.</span>
                    </h2>
                </Reveal>
                <ol className="relative space-y-3">
                    {FLOW.map(({ icon: Icon, title, text }, i) => (
                        <Reveal key={title} as="li" delay={i * 80}>
                            <div className="flex items-start gap-5 rounded-2xl border border-border bg-card p-5">
                                <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary">
                                    <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                                </span>
                                <div>
                                    <p className="text-base font-semibold">
                                        <span className="mr-2 text-muted-foreground tabular-nums">0{i + 1}</span>
                                        {title}
                                    </p>
                                    <p className="mt-1 text-sm leading-6 text-muted-foreground">{text}</p>
                                </div>
                            </div>
                        </Reveal>
                    ))}
                </ol>
            </div>
        </section>
    );
}

/** The first of the add-ons nobody has built yet, each one open for a developer to take, and the way to all of them. */
export function OpenForDevelopers({ ideas, total }: { ideas: { name: string; text: string }[]; total: number }): ReactElement | null {
    if (ideas.length === 0) return null;
    return (
        <section id="opportunities" className="scroll-mt-20 pb-24" aria-labelledby="opportunities-title">
            <span id="requested" className="block scroll-mt-20" aria-hidden="true" />
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="opportunities-title" className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            Requested plugins
                        </h2>
                        <p className="mt-2 max-w-xl text-base text-muted-foreground">
                            Add-ons pros have asked for that nobody has built yet. Take one, build it, and it reaches
                            every pro on Hometown.
                        </p>
                    </div>
                    <a href="/requests" className="inline-flex items-center gap-1.5 text-sm font-semibold underline-offset-4 hover:underline">
                        See all {String(total)} requests
                        <ArrowRight className="h-4 w-4" aria-hidden="true" />
                    </a>
                </Reveal>
                <div className="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {ideas.map((idea, i) => (
                        <Reveal key={idea.name} delay={(i % 3) * 70}>
                            <a
                                href={`/contact?subject=${encodeURIComponent(`Developer program: I want to build ${idea.name}`)}`}
                                className="group flex h-full flex-col rounded-2xl border border-dashed border-foreground/20 bg-card/60 p-5 transition duration-300 hover:-translate-y-0.5 hover:border-foreground/40 hover:bg-card"
                            >
                                <span className="flex items-start justify-between gap-3">
                                    <span className="text-base font-semibold">{idea.name}</span>
                                    <span className="shrink-0 rounded-full border border-border px-2.5 py-0.5 text-[11px] font-semibold text-muted-foreground">
                                        Open
                                    </span>
                                </span>
                                <span className="mt-2 flex-1 text-sm leading-6 text-muted-foreground">{idea.text}</span>
                                <span className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold">
                                    I want to build it
                                    <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" aria-hidden="true" />
                                </span>
                            </a>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

/** The questions a pro asks before turning an add-on on; Google reads the same answers (SeoFor::store). */
export function StoreFaq({ faq }: { faq: { q: string; a: string }[] }): ReactElement | null {
    if (faq.length === 0) return null;
    return (
        <section className="py-24" aria-labelledby="store-faq-title">
            <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <h2 id="store-faq-title" className="text-center text-3xl font-semibold tracking-tight sm:text-4xl">
                        Store questions, answered.
                    </h2>
                </Reveal>
                <div className="mt-12 divide-y divide-border border-y border-border">
                    {faq.map((item, i) => (
                        <Reveal key={item.q} delay={i * 40}>
                            <details className="group py-5">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-6 text-left text-base font-semibold [&::-webkit-details-marker]:hidden">
                                    {item.q}
                                    <Plus
                                        className="h-5 w-5 shrink-0 text-muted-foreground transition-transform duration-300 group-open:rotate-45"
                                        aria-hidden="true"
                                    />
                                </summary>
                                <p className="mt-3 pr-10 text-sm leading-7 text-muted-foreground">{item.a}</p>
                            </details>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

/** The last word: start free, then turn on what the work needs. */
export function StoreCta(): ReactElement {
    return (
        <section className="pb-24" aria-labelledby="store-cta">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="relative overflow-hidden rounded-3xl bg-zinc-950 px-8 py-16 text-white sm:px-16 sm:py-20">
                        <div className="relative z-10 grid grid-cols-1 items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
                            <div>
                                <h2 id="store-cta" className="text-3xl font-semibold tracking-tight sm:text-5xl">
                                    Run the business you want.
                                </h2>
                                <p className="mt-4 max-w-lg text-base text-white/70">
                                    Start free, then add what the work needs. Everything lives in one account, on the
                                    web and in your pocket.
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-3 lg:justify-end">
                                <a
                                    href="/register"
                                    className="inline-flex items-center gap-2 rounded-full bg-white px-7 py-4 text-sm font-semibold text-zinc-950 transition-transform hover:-translate-y-0.5"
                                >
                                    Start free
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                                <a
                                    href={portalStore()}
                                    className="inline-flex items-center gap-2 rounded-full border border-white/25 px-7 py-4 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                                >
                                    Open the store
                                </a>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
