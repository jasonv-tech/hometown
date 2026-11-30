import type { ReactElement } from 'react';
import { Check, ArrowRight, Star } from 'lucide-react';
import { Reveal } from '@/components/shared/Reveal';
import { SectionHeading } from './Section';
import { FREE_UNTIL_LABEL, PRICE_LINE } from '@/web/lib/offer';

const includedFeatures: string[] = [
    'Your own business phone number',
    'Unlimited automated bookings',
    'Unlimited customer chat',
    'Unlimited referrals between pros',
    'Full CRM (quotes, invoices, customers, calendar)',
    'Public verified profile + reviews',
    'ID verification by our team',
    '2-pros-per-trade-per-area territory protection',
    'Support from our team',
];

interface PricingTierProps {
    /** Set when the component is rendered inside a section with its own heading; the H2 inside the card downgrades to a span */
    embedded?: boolean;
    /** Override the CTA target. Defaults to /register */
    href?: string;
    /** Override the CTA label */
    ctaLabel?: string;
}

const PROMISES = ['No credit card required', 'Cancel anytime, no fee', 'Homeowners are always free'];

function Offer({ href, ctaLabel }: { href: string; ctaLabel: string }): ReactElement {
    return (
        <div className="flex flex-col">
            <span className="inline-flex w-fit items-center gap-1.5 rounded-full border border-success/25 bg-success/10 px-3 py-1 text-xs font-semibold tracking-wider text-success-ink uppercase">
                <Star className="h-3.5 w-3.5" aria-hidden="true" />
                Limited launch offer
            </span>

            <p className="mt-4 text-sm font-semibold tracking-wider text-muted-foreground uppercase">Workforce plan</p>

            {/* The price itself reads $0, not "FREE". */}
            <div className="mt-4 flex items-baseline gap-3">
                <span className="font-display text-7xl font-semibold tracking-[-0.04em] text-foreground sm:text-8xl">
                    $0
                </span>
                <span className="text-base text-muted-foreground">full access until {FREE_UNTIL_LABEL}</span>
            </div>

            <p className="mt-3 text-sm text-muted-foreground">
                After {FREE_UNTIL_LABEL}: {PRICE_LINE} No card today, and no contract.
            </p>

            {/* Copy from the business owner, kept word for word. */}
            <p className="mt-6 text-sm leading-relaxed text-muted-foreground">
                <span className="font-semibold text-foreground">Our goal:</span> Create the largest network of small
                business owners in America, where everyone helps each other succeed and the person doing the work keeps
                100% of the money they make.
            </p>

            <p className="mt-4 text-sm leading-relaxed text-muted-foreground">
                <span className="font-semibold text-foreground">How we get there:</span> the tools to win and run every
                job, customers who stay yours, and a network of local pros who pass work to one another.
            </p>

            <a
                href={href}
                className="group mt-8 inline-flex h-12 items-center justify-center gap-2 rounded-full bg-foreground px-7 text-sm font-semibold text-background shadow-[inset_0_1px_0_rgb(255_255_255/0.18),0_10px_30px_-12px_rgb(9_9_11/0.6)] transition-transform duration-300"
            >
                {ctaLabel}
                <ArrowRight className="h-4 w-4 transition-transform duration-300" aria-hidden="true" />
            </a>

            <ul className="mt-6 space-y-1.5 text-xs text-muted-foreground">
                {PROMISES.map((line) => (
                    <li key={line} className="flex items-center gap-2">
                        <Check className="h-3.5 w-3.5 shrink-0 text-success-ink" aria-hidden="true" />
                        {line}
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Included(): ReactElement {
    return (
        <div>
            <p className="text-sm font-semibold tracking-wider text-muted-foreground uppercase">Everything included</p>
            <ul className="mt-5 space-y-3">
                {includedFeatures.map((feature) => (
                    <li key={feature} className="flex items-start gap-3">
                        <span className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-success/15 text-success-ink">
                            <Check className="h-3 w-3" aria-hidden="true" />
                        </span>
                        <span className="text-sm leading-6 text-foreground">{feature}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

export function PricingTier({
    embedded = false,
    href = '/register',
    ctaLabel = 'Get full access free',
}: PricingTierProps): ReactElement {
    return (
        <section
            className={embedded ? 'relative' : 'relative py-16 sm:py-24'}
            aria-labelledby={embedded ? undefined : 'pricing-tier-title'}
        >
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                {!embedded ? (
                    <SectionHeading
                        id="pricing-tier-title"
                        eyebrow="Pricing"
                        title={
                            <>
                                Every tool. <span className="text-success-ink">Free until {FREE_UNTIL_LABEL}.</span>
                            </>
                        }
                        lede="Until then you get all of it. After that, keep the plan that fits how you work, and add only what you choose."
                    />
                ) : null}

                <Reveal delay={embedded ? 0 : 120}>
                    {/* The one card on the page with a light running round its edge: it is the offer. */}
                    <div
                        className={`relative overflow-hidden rounded-xl border border-border bg-card shadow-[var(--shadow-tile)] ${embedded ? '' : 'mt-12 sm:mt-14'}`}
                    >
                        <div className="relative grid gap-10 p-8 sm:p-12 lg:grid-cols-2 lg:gap-12">
                            <Offer href={href} ctaLabel={ctaLabel} />
                            <Included />
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
