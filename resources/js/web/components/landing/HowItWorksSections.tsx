import type { ReactElement } from 'react';
import { ArrowRight, MessageSquare, CheckCircle2, Star, Quote } from 'lucide-react';
import { FREE_UNTIL_LABEL } from '@/web/lib/offer';
import { Reveal } from '@/components/shared/Reveal';
import { ChatDemoInline } from '@/web/components/landing/ChatDemoInline';
import { REVIEWS } from '@/data/reviewsData';

/** Harris Constant: a pro there within hours, from the reviews on Google. */
const quoted = REVIEWS.find((review) => review.id === 7) ?? REVIEWS[0];

function QuotedReview(): ReactElement | null {
    if (!quoted) return null;
    return (
        <Reveal delay={120}>
            <div className="mt-12 rounded-3xl border border-border bg-background p-8 sm:p-12">
                <Quote className="h-8 w-8 text-foreground/30" aria-hidden="true" />
                {/* A real review, word for word, from the Google reviews the site shows everywhere else. */}
                <p className="mt-4 text-2xl leading-relaxed font-medium text-foreground sm:text-3xl">
                    &ldquo;{quoted.text}&rdquo;
                </p>
                <div className="mt-6 flex items-center gap-3">
                    <span className="text-primary" aria-label={`${String(quoted.rating)} out of 5 stars`}>
                        {'★'.repeat(quoted.rating)}
                    </span>
                    <a
                        href={quoted.reviewUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-sm text-muted-foreground underline-offset-4 hover:underline"
                    >
                        {quoted.name}, on Google
                    </a>
                </div>
            </div>
        </Reveal>
    );
}

export function ContractorExtras(): ReactElement {
    const features = [
        {
            title: 'Quotes and invoices',
            body: 'Quotes and invoices with your business name on them. Your customer gets each invoice by email, with a link to the PDF.',
            tag: 'CRM',
        },
        {
            title: 'Customers, all in one place',
            body: "Every customer's full history: appointments, conversations, photos, notes. Quick search, no spreadsheet.",
            tag: 'CRM',
        },
        {
            title: 'Calendar that respects your hours',
            body: 'You set when you work, and customer bookings stay inside those hours. In the app you drag a job to a new time.',
            tag: 'Scheduling',
        },
        {
            title: 'Quests, levels & leaderboard',
            body: 'Complete jobs to earn XP and move up the ranks, from Initiate to Sovereign.',
            tag: 'Network',
        },
    ];

    return (
        <section className="border-y border-border bg-card/40 py-24" aria-labelledby="contractor-extras-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="contractor-extras-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            What you get the moment you sign up.
                        </h2>
                        <p className="mt-4 text-base text-muted-foreground">
                            Customers can book you once our team approves you. The CRM works from day one.
                        </p>
                    </div>
                </Reveal>

                <div className="mt-12 grid gap-6 md:grid-cols-2">
                    {features.map((f, i) => (
                        <Reveal key={f.title} delay={i * 80}>
                            <div className="h-full rounded-2xl border border-border bg-background p-7">
                                <span className="inline-flex items-center rounded-full bg-foreground/10 px-2.5 py-0.5 text-[10px] font-semibold tracking-wider text-foreground uppercase">
                                    {f.tag}
                                </span>
                                <h3 className="mt-3 text-xl font-semibold tracking-tight text-foreground">{f.title}</h3>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">{f.body}</p>
                            </div>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

export function HomeownerExtras(): ReactElement {
    return (
        <section className="border-y border-border bg-card/40 py-24" aria-labelledby="homeowner-extras-title">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="homeowner-extras-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            For homeowners
                        </h2>
                    </div>
                </Reveal>

                <QuotedReview />

                <Reveal delay={200}>
                    <div className="mt-12 grid gap-6 sm:grid-cols-3">
                        {[
                            {
                                icon: <Star className="h-5 w-5 text-foreground" />,
                                t: 'Verified by our team',
                                b: 'A person on our team verifies each pro before customers can book them.',
                            },
                            {
                                icon: <CheckCircle2 className="h-5 w-5 text-emerald-500" />,
                                t: 'No fee to us',
                                b: 'You pay the pro directly.',
                            },
                            {
                                icon: <MessageSquare className="h-5 w-5 text-foreground" />,
                                t: 'Chat with your pro',
                                b: 'Message your pro from your account.',
                            },
                        ].map((it) => (
                            <div key={it.t} className="rounded-2xl border border-border bg-background p-6">
                                <div className="flex items-center gap-3">
                                    {it.icon}
                                    <p className="text-sm font-semibold text-foreground">{it.t}</p>
                                </div>
                                <p className="mt-2 text-sm text-muted-foreground">{it.b}</p>
                            </div>
                        ))}
                    </div>
                </Reveal>
            </div>
        </section>
    );
}

export function AiSection(): ReactElement {
    return (
        <section className="py-24" id="ai" aria-labelledby="ai-title">
            <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                            Scheduling, up close
                        </p>
                        <h2
                            id="ai-title"
                            className="mt-4 text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            A sample conversation with Homie.
                        </h2>
                        <p className="mt-4 text-base text-muted-foreground">
                            Plain-English requests turn into scoped jobs, priced and scheduled. No forms, no quote game.
                        </p>
                    </div>
                </Reveal>

                <div className="mt-12">
                    <Reveal>
                        <ChatDemoInline />
                    </Reveal>
                </div>
            </div>
        </section>
    );
}

export function FinalCta(): ReactElement {
    return (
        <section className="py-24" aria-labelledby="final-cta">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="relative overflow-hidden rounded-3xl bg-zinc-950 p-10 text-white sm:p-16 dark:border dark:border-border dark:bg-card">
                        <div className="relative z-10 mx-auto max-w-2xl text-center">
                            <h2
                                id="final-cta"
                                className="text-3xl font-semibold tracking-tight text-balance sm:text-5xl"
                            >
                                Ready to see your calendar fill up?
                            </h2>
                            <p className="mt-4 text-base text-white/80">
                                Every tool is free until {FREE_UNTIL_LABEL}. No credit card.
                            </p>
                            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                                <a
                                    href="/register"
                                    className="inline-flex items-center gap-2 rounded-full bg-white px-7 py-4 text-sm font-semibold text-zinc-950 transition-transform"
                                >
                                    Get full access free
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                                <a
                                    href="/pricing"
                                    className="inline-flex items-center gap-2 rounded-full border border-white/25 px-7 py-4 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                                >
                                    See pricing
                                </a>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
