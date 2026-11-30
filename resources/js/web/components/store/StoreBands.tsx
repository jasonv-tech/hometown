import type { ReactElement } from 'react';
import { ArrowRight, Check, Clock, MousePointerClick, Search, Zap } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';
import type { ComingPlugin, StorePlugin } from './types';
import { iconOf } from '@/components/shared/pluginIcons';
import { portalStore, priceOf, shortName } from './types';

const SETS_UP = [
    'The trades you offer',
    'A starting hourly rate',
    'Your weekly hours',
    'Punch lists for the usual jobs',
    'The messages customers get',
];

/** The one-step business setups, on a dark band: what each one fills in, and the four there are today. */
export function BusinessInABox({ boxes }: { boxes: StorePlugin[] }): ReactElement | null {
    if (boxes.length === 0) return null;
    return (
        <section className="bg-zinc-950 py-24 text-white sm:py-28" aria-labelledby="box-title">
            <div className="mx-auto grid max-w-7xl grid-cols-1 gap-14 px-4 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:px-8">
                <Reveal>
                    <p className="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.18em] text-white/60 uppercase">
                        <span className="h-1.5 w-1.5 rounded-full bg-primary" aria-hidden="true" />
                        Business-in-a-Box
                    </p>
                    <h2 id="box-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-5xl">
                        Start a new line of work in one step.
                    </h2>
                    <p className="mt-5 max-w-md text-base leading-7 text-white/70">
                        Each setup fills in what a new business needs on day one. It only fills what is still empty, so
                        nothing you already set is touched.
                    </p>
                    <ul className="mt-8 space-y-3">
                        {SETS_UP.map((item) => (
                            <li key={item} className="flex items-center gap-3 text-sm text-white/85">
                                <span className="inline-flex h-5 w-5 items-center justify-center rounded-full bg-primary">
                                    <Check className="h-3 w-3 text-zinc-950" aria-hidden="true" />
                                </span>
                                {item}
                            </li>
                        ))}
                    </ul>
                </Reveal>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {boxes.map((box, i) => {
                        const Icon = iconOf(box.slug);
                        return (
                            <Reveal key={box.slug} delay={i * 90}>
                                <a
                                    href={portalStore(box.slug)}
                                    className="group flex h-full flex-col rounded-2xl border border-white/10 bg-white/[0.04] p-6 transition duration-300 hover:-translate-y-1 hover:border-white/25 hover:bg-white/[0.07]"
                                >
                                    <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                                        <Icon className="h-6 w-6 text-zinc-950" aria-hidden="true" />
                                    </span>
                                    <h3 className="mt-6 text-xl font-semibold">{shortName(box.name)}</h3>
                                    <p className="mt-2 flex-1 text-sm leading-6 text-white/65">{box.tagline}</p>
                                    <span className="mt-6 flex items-center justify-between text-sm">
                                        <span className="font-semibold text-white/80">{priceOf(box)}</span>
                                        <span className="inline-flex items-center gap-1.5 font-semibold">
                                            Set it up
                                            <ArrowRight
                                                className="h-4 w-4 transition-transform group-hover:translate-x-1"
                                                aria-hidden="true"
                                            />
                                        </span>
                                    </span>
                                </a>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

const STEPS = [
    { icon: Search, title: 'Pick what you need', text: 'Browse by shelf or search for the work you do.' },
    {
        icon: MousePointerClick,
        title: 'Turn it on',
        text: 'From the app or the web, with the login you already have. Paid add-ons are monthly.',
    },
    {
        icon: Zap,
        title: 'Use it right away',
        text: 'It shows up where you work: your quotes, your calendar, your messages.',
    },
];

/** Three steps from the store to the work. */
export function HowAddOnsWork(): ReactElement {
    return (
        <section className="py-24 sm:py-28" aria-labelledby="steps-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal className="mx-auto max-w-2xl text-center">
                    <h2 id="steps-title" className="text-3xl font-semibold tracking-tight sm:text-4xl">
                        From the store to the job in a minute.
                    </h2>
                    <p className="mt-3 text-base text-muted-foreground">No installs, no setup calls, nothing to move over.</p>
                </Reveal>
                <ol className="relative mt-16 grid grid-cols-1 gap-10 md:grid-cols-3 md:gap-8">
                    <span
                        className="absolute top-6 right-[16%] left-[16%] hidden h-px bg-border md:block"
                        aria-hidden="true"
                    />
                    {STEPS.map(({ icon: Icon, title, text }, i) => (
                        <Reveal key={title} as="li" delay={i * 120} className="relative text-center">
                            <span className="relative z-10 mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full border border-border bg-card shadow-sm">
                                <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                            </span>
                            <p className="mt-5 text-xs font-semibold tracking-[0.16em] text-muted-foreground uppercase">
                                Step {i + 1}
                            </p>
                            <h3 className="mt-1.5 text-lg font-semibold">{title}</h3>
                            <p className="mx-auto mt-2 max-w-xs text-sm leading-6 text-muted-foreground">{text}</p>
                        </Reveal>
                    ))}
                </ol>
            </div>
        </section>
    );
}

/** Add-ons that are built and wait on a price or a partner: shown so pros know what is next, never sold. */
export function ComingSoon({ coming }: { coming: ComingPlugin[] }): ReactElement | null {
    if (coming.length === 0) return null;
    return (
        <section className="pb-24" aria-labelledby="coming-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="coming-title" className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            In the works
                        </h2>
                        <p className="mt-2 text-sm text-muted-foreground">Built, and on their way to the store.</p>
                    </div>
                </Reveal>
                <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {coming.map((plugin, i) => {
                        const Icon = iconOf(plugin.slug);
                        return (
                            <Reveal key={plugin.slug} delay={i * 90}>
                                <div className="flex h-full items-start gap-5 rounded-2xl border border-dashed border-border bg-card/60 p-6">
                                    <span className="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-muted">
                                        <Icon className="h-6 w-6 text-muted-foreground" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <p className="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-[0.16em] text-muted-foreground uppercase">
                                            <Clock className="h-3.5 w-3.5" aria-hidden="true" />
                                            Coming soon
                                        </p>
                                        <h3 className="mt-1.5 text-lg font-semibold">{plugin.name}</h3>
                                        <p className="mt-1 text-sm leading-6 text-muted-foreground">{plugin.tagline}</p>
                                    </div>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
