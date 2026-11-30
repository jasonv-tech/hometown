import type { ReactElement } from 'react';
import { Heart, Shield, Zap, Star, ArrowRight, ShieldCheck, BadgeDollarSign, Network, MapPin } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { StatCounter } from '@/web/components/landing/StatCounter';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import { FREE_UNTIL_LABEL } from '@/web/lib/offer';
import { Manifesto } from '@/web/components/landing/Manifesto';
import { HomieFloatingChat } from '@/web/components/landing/HomieFloatingChat';
import { PageHero } from '@/web/components/landing/PageHero';

const values = [
    {
        icon: Heart,
        title: 'Solo-first',
        body: 'We build for one-person businesses first, and every feature is judged by how it works for them.',
    },
    {
        icon: Shield,
        title: 'Every pro is reviewed',
        body: 'A person on our team reviews each pro before customers can book them. Nobody is approved automatically.',
    },
    {
        icon: Zap,
        title: 'No paid placement',
        body: 'There are no ads on Hometown Workforce, and no pro can pay to be shown first.',
    },
    {
        icon: MapPin,
        title: 'Local over scale',
        body: 'We approve at most two pros per trade in each area, so each one gets enough work to build on.',
    },
];

const differentiators = [
    {
        icon: Star,
        title: 'Homie answers your customers',
        body: 'Customers describe the job. Homie asks what it needs, gives a price and books a time you have open.',
    },
    {
        icon: ShieldCheck,
        title: 'Only 2 per trade per area',
        body: "Real territory protection. You're not 1 of 80 plumbers in a list, you're 1 of 2.",
    },
    {
        icon: Network,
        title: 'Pro-to-pro referrals',
        body: 'Solo pros pass the jobs they can’t take to each other, for a commission they agree on.',
    },
    {
        icon: BadgeDollarSign,
        title: `Free until ${FREE_UNTIL_LABEL}.`,
        body: 'No per-lead fees and no cut of your jobs. Free to start, then a flat monthly or yearly plan.',
    },
];

export default function AboutPageV2(): ReactElement {
    return (
        <div className="relative min-h-screen overflow-x-hidden bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
            >
                Skip to content
            </a>

            <GlassNavbar />

            <main id="main">
                <PageHero
                    large
                    eyebrow="About Hometown Workforce"
                    title="Software for the pro"
                    titleRest="who works alone."
                    lead="Homie books customers into the hours you set, the CRM keeps your quotes and invoices, and you pay no lead fees."
                />
                <Manifesto />
                <ValuesSection />
                <DifferentiatorsSection />
                <StatsSection />
                <FinalCta />
            </main>

            <FooterExtended />
            <HomieFloatingChat />
        </div>
    );
}

function ValuesSection() {
    return (
        <section className="border-y border-border bg-card/40 py-24" aria-labelledby="values-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="values-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            What we hold to
                        </h2>
                    </div>
                </Reveal>

                <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {values.map((v, i) => {
                        const Icon = v.icon;
                        return (
                            <Reveal key={v.title} delay={i * 80}>
                                <div className="h-full rounded-2xl border border-border bg-background p-7">
                                    <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-foreground/10 text-foreground">
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <h3 className="mt-5 text-lg font-semibold tracking-tight text-balance text-foreground lg:min-h-[2lh]">
                                        {v.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-pretty text-muted-foreground">{v.body}</p>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function DifferentiatorsSection() {
    return (
        <section className="py-24" aria-labelledby="diff-title">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="diff-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            What makes us different
                        </h2>
                    </div>
                </Reveal>

                <div className="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    {differentiators.map((d, i) => {
                        const Icon = d.icon;
                        return (
                            <Reveal key={d.title} delay={i * 80}>
                                <div className="h-full rounded-2xl border border-border bg-card p-7 transition-colors hover:border-foreground/30">
                                    <span className="inline-flex h-10 w-10 items-center justify-center rounded-full bg-foreground/10 text-foreground">
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <h3 className="mt-5 text-lg font-semibold tracking-tight text-balance text-foreground lg:min-h-[2lh]">
                                        {d.title}
                                    </h3>
                                    <p className="mt-2 text-sm leading-6 text-pretty text-muted-foreground">{d.body}</p>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

function StatsSection() {
    return (
        <section className="border-y border-border bg-card/40 py-16" aria-labelledby="about-stats-title">
            <h2 id="about-stats-title" className="sr-only">
                What pros and customers can count on
            </h2>
            {/* Facts that hold on any day, not counts that would need measuring. */}
            <div className="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
                <StatCounter value={0} prefix="$" label="Per-lead fees" />
                <StatCounter value={0} suffix="%" label="Taken from a pro’s jobs" />
                <StatCounter value={0} prefix="$" label="Fee for homeowners" />
                <StatCounter value={24} suffix="/7" label="Homie answers on the website" />
            </div>
        </section>
    );
}

function FinalCta() {
    return (
        <section className="py-24" aria-labelledby="about-final-cta">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="relative overflow-hidden rounded-3xl bg-zinc-950 p-10 text-white sm:p-16 dark:border dark:border-border dark:bg-card">
                        <div className="relative z-10 mx-auto max-w-2xl text-center">
                            <h2 id="about-final-cta" className="text-3xl font-semibold tracking-tight sm:text-5xl">
                                Be part of the network
                            </h2>
                            <p className="mt-4 text-base text-white/80">
                                Pros anywhere in the US can sign up. Every tool is free until {FREE_UNTIL_LABEL}.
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
                                    href="/contact"
                                    className="inline-flex items-center gap-2 rounded-full border border-white/25 px-7 py-4 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                                >
                                    Talk to the team
                                </a>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
