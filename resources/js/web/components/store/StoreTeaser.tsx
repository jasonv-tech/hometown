import type { ReactElement } from 'react';
import { ArrowRight, Camera, FileText, Layers } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';

const SHELVES = [
    { icon: Camera, title: 'Photo estimates', text: 'A price range from one photo of the job.', href: '/store#catalog' },
    { icon: FileText, title: 'Quote templates', text: 'Start each quote from your own lines.', href: '/store#catalog' },
    { icon: Layers, title: 'Business-in-a-Box', text: 'Set up a new line of work in one step.', href: '/store#catalog' },
];

/** The store, one band long, under a plan: what a pro can add once the plan is in place. No prices, so it never
 * disagrees with the store, whose prices the team sets in the panel. */
export function StoreTeaser(): ReactElement {
    return (
        <section className="py-20 sm:py-24" aria-labelledby="store-teaser-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="grid grid-cols-1 items-center gap-10 rounded-3xl border border-border bg-card p-8 sm:p-12 lg:grid-cols-[0.85fr_1.15fr]">
                        <div>
                            <p className="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                                <span className="h-1.5 w-1.5 rounded-full bg-primary" aria-hidden="true" />
                                Hometown Store
                            </p>
                            <h2 id="store-teaser-title" className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">
                                Need more? Add it from the store.
                            </h2>
                            <p className="mt-4 text-base leading-7 text-muted-foreground">
                                Add-ons turn on from the account you already use, on the web and in the app. Many are
                                free.
                            </p>
                            <a
                                href="/store"
                                className="group mt-8 inline-flex items-center gap-2 rounded-full bg-foreground px-6 py-3.5 text-sm font-semibold text-background transition-transform hover:-translate-y-0.5"
                            >
                                Visit the store
                                <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" aria-hidden="true" />
                            </a>
                        </div>
                        <ul className="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                            {SHELVES.map(({ icon: Icon, title, text, href }, i) => (
                                <Reveal key={title} as="li" delay={i * 90}>
                                    <a
                                        href={href}
                                        className="group flex h-full flex-col rounded-2xl border border-border bg-background p-5 transition duration-300 hover:-translate-y-1 hover:border-foreground/20 hover:shadow-[0_20px_40px_-24px_rgba(0,0,0,0.25)]"
                                    >
                                        <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-primary">
                                            <Icon className="h-5 w-5 text-foreground" aria-hidden="true" />
                                        </span>
                                        <span className="mt-5 text-base font-semibold">{title}</span>
                                        <span className="mt-1 text-sm leading-6 text-muted-foreground">{text}</span>
                                    </a>
                                </Reveal>
                            ))}
                        </ul>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
