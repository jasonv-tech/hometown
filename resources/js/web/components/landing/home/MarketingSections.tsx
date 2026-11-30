import type { ReactElement } from 'react';
import { ArrowRight, ArrowDown, Check, Network } from 'lucide-react';
import { REVIEW_SUMMARY } from '@/data/reviewsData';
import GoogleReviewsSection from '@/web/components/GoogleReviewsSection';
import type { Audience } from '@/web/components/landing/AudienceToggle';
import { ChatDemoInline } from '@/web/components/landing/ChatDemoInline';
import { Section, SectionHeading } from '@/web/components/landing/Section';
import { FREE_UNTIL_LABEL } from '@/web/lib/offer';
import { homeownerFaqs, proFaqs } from './homeFaqs';

/*  Social Network Pitch                                                      */

export function SocialNetworkPitch(): ReactElement {
    return (
        <Section labelledBy="network-pitch-title" width="narrow" className="border-y border-border/70 bg-card/40">
            <div className="text-center">
                <div className="relative mx-auto mb-6 flex h-14 w-14 items-center justify-center" aria-hidden="true">
                    <span className="absolute -inset-3 rounded-[1.4rem] border border-foreground/25" />
                    <span className="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-foreground text-background shadow-[0_12px_30px_-12px_rgb(9_9_11/0.6)]">
                        <Network className="h-7 w-7" />
                    </span>
                </div>
            </div>
            <SectionHeading
                id="network-pitch-title"
                title="Join a network where solo pros pass each other work"
                lede="Consumers tell us what they need and we book it. The CRM keeps it organized. Referrals keep jobs flowing. Built for the pro flying solo."
            />
            <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a
                    href="/register"
                    className="group inline-flex h-12 items-center gap-2 rounded-full bg-foreground px-7 text-sm font-semibold text-background shadow-[inset_0_1px_0_rgb(255_255_255/0.18),0_10px_30px_-12px_rgb(9_9_11/0.6)] transition-transform duration-300"
                >
                    Start free, no card required
                    <ArrowRight className="h-4 w-4 transition-transform duration-300" aria-hidden="true" />
                </a>
                <a
                    href="#marketing-content"
                    className="inline-flex h-12 items-center gap-2 rounded-full px-5 text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    onClick={(e) => {
                        e.preventDefault();
                        document.getElementById('marketing-content')?.scrollIntoView({ behavior: 'smooth' });
                    }}
                >
                    See more
                    <ArrowDown className="h-4 w-4" aria-hidden="true" />
                </a>
            </div>
        </Section>
    );
}

/*  Marketing Sections (below the fold)                                       */

export function DemoSection(): ReactElement {
    return (
        <Section id="live-demo" labelledBy="demo-title">
            <SectionHeading
                id="demo-title"
                eyebrow="See it in action"
                title="Send a photo and a line about the job, and Homie books it."
                lede="Tell Homie what you need the way you’d tell a neighbor. It gives you a price range and the open times of a pro our team has verified."
            />
            <div className="mt-10 sm:mt-14">
                <ChatDemoInline />
            </div>
        </Section>
    );
}

export function ReviewsSection(): ReactElement {
    return (
        <Section labelledBy="reviews-title" width="wide">
            <SectionHeading
                id="reviews-title"
                eyebrow="Reviews on Google"
                title={`${REVIEW_SUMMARY.rating.toFixed(1)} stars across ${String(REVIEW_SUMMARY.total)} reviews.`}
            />
            <div className="mt-10 sm:mt-14">
                <GoogleReviewsSection embedded />
            </div>
        </Section>
    );
}

export function FaqSection({ audience }: { audience: Audience }): ReactElement {
    const forHomeowners = audience === 'homeowner';
    const list = forHomeowners ? homeownerFaqs : proFaqs;
    return (
        <Section labelledBy="faq-title" width="narrow">
            <SectionHeading
                id="faq-title"
                eyebrow="FAQ"
                title="Common questions"
                lede={forHomeowners ? 'What homeowners ask us most.' : 'What pros ask us most before they sign up.'}
            />
            <div className="mt-12 divide-y divide-border rounded-2xl border border-border/80 bg-card px-5 shadow-[var(--surface-highlight),var(--shadow-tile)] sm:px-7">
                {list.map((faq) => (
                    <details key={faq.q} className="group py-5">
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-6 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-4 focus-visible:ring-offset-background focus-visible:outline-none">
                            <span className="text-base font-medium text-foreground transition-colors group-hover:text-foreground sm:text-lg">
                                {faq.q}
                            </span>
                            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-border text-muted-foreground transition-[transform,background-color,color] duration-300 group-open:rotate-45 group-open:bg-foreground group-open:text-background">
                                <span className="text-xl leading-none">+</span>
                            </span>
                        </summary>
                        <p className="mt-3 pr-12 text-sm leading-7 text-muted-foreground">{faq.a}</p>
                    </details>
                ))}
            </div>
        </Section>
    );
}

export function FinalCta(): ReactElement {
    return (
        <Section labelledBy="final-cta">
            <div className="relative isolate overflow-hidden rounded-[2rem] border border-white/10 bg-zinc-950 px-6 py-14 text-white sm:px-16 sm:py-20">
                <div className="relative mx-auto max-w-2xl text-center">
                    <SectionHeading
                        id="final-cta"
                        tone="inverse"
                        eyebrow={`Free until ${FREE_UNTIL_LABEL}`}
                        title="Set your hours today, and Homie starts booking once you are approved."
                        lede={`Sign up without a card. Every Workforce tool is free until ${FREE_UNTIL_LABEL}.`}
                    />
                    <div className="mt-9 flex flex-wrap items-center justify-center gap-3">
                        <a
                            href="/register"
                            className="inline-flex h-12 items-center gap-2 rounded-full bg-primary px-7 text-sm font-semibold text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
                        >
                            Get full access free
                            <ArrowRight className="h-4 w-4" aria-hidden="true" />
                        </a>
                        <a
                            href="/how-it-works"
                            className="inline-flex h-12 items-center gap-2 rounded-full border border-white/30 bg-transparent px-7 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                        >
                            See how it works
                        </a>
                    </div>
                    <ul className="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-white/70">
                        <li className="inline-flex items-center gap-1.5">
                            <Check className="h-3.5 w-3.5" aria-hidden="true" /> No credit card today
                        </li>
                        <li className="inline-flex items-center gap-1.5">
                            <Check className="h-3.5 w-3.5" aria-hidden="true" /> Cancel anytime
                        </li>
                        <li className="inline-flex items-center gap-1.5">
                            <Check className="h-3.5 w-3.5" aria-hidden="true" /> Support from our team
                        </li>
                    </ul>
                </div>
            </div>
        </Section>
    );
}
