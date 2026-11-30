import type { ReactElement } from 'react';
import { Check, ArrowRight } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import { PricingTier } from '@/web/components/landing/PricingTier';
import { ComparisonTable } from '@/web/components/landing/ComparisonTable';
import { HomieFloatingChat } from '@/web/components/landing/HomieFloatingChat';
import { FREE_UNTIL_LABEL, PRICE_LINE } from '@/web/lib/offer';
import { PageHero } from '@/web/components/landing/PageHero';
import { StoreTeaser } from '@/web/components/store/StoreTeaser';

interface FeatureRow {
    group: string;
    items: { name: string; description?: string }[];
}

const matrix: FeatureRow[] = [
    {
        group: 'Smart scheduling',
        items: [
            { name: 'Unlimited bookings', description: 'No cap on how many jobs Homie books for you.' },
            {
                name: 'Photos and plain words',
                description: 'Customers send a photo and describe the job, and Homie sizes it.',
            },
            { name: 'Prices before booking', description: 'Customers see a price range before they book.' },
            {
                name: 'Drag-and-drop calendar',
                description: 'New bookings land on your calendar. In the app you drag a job to a new time.',
            },
        ],
    },
    {
        group: 'CRM',
        items: [
            { name: 'Unlimited customers and jobs', description: 'No limit on customers or jobs.' },
            {
                name: 'Quotes and invoices',
                description: 'With your business name on them. Invoices reach your customer by email.',
            },
            { name: 'Customer chat with images', description: 'Coordinate access, share photos, confirm scope.' },
            { name: 'Public verified profile', description: 'Your storefront on Hometown: reviews, photos, services.' },
        ],
    },
    {
        group: 'Network',
        items: [
            { name: 'Pass jobs to your network', description: 'Hand a job to a verified pro nearby.' },
            { name: 'Referral commissions', description: 'Each referral notes the commission you agreed on.' },
            {
                name: 'Territory protection (2-per-trade)',
                description: 'No more than 2 pros per trade per service area.',
            },
            { name: 'Quests, ranks & leaderboard', description: 'Earn levels and recognition for completed work.' },
        ],
    },
    {
        group: 'Support',
        items: [
            {
                name: 'Identity verification',
                description: 'A person on our team reviews it and emails you when you are approved.',
            },
            { name: 'Support from our team', description: 'A person on our team answers when you call or write.' },
            { name: 'Mobile apps (iOS & Android)', description: 'Run your business from the truck.' },
        ],
    },
];

// Google reads these through SeoFor::pricingFaq, which copies them word for word: change both.
const pricingFaqs: { q: string; a: string }[] = [
    {
        q: `What happens after ${FREE_UNTIL_LABEL}?`,
        a: `The free tools stay free. The tools that need a plan pause until you choose one in the app. ${PRICE_LINE} Every plan starts with a 7-day free trial, and nobody is charged without choosing a plan. Cancel anytime, no fee.`,
    },
    {
        q: 'Do I need a credit card today?',
        a: `No. There is no card to enter. From ${FREE_UNTIL_LABEL} you choose a plan in the app, and only if you want the tools that need one.`,
    },
    {
        q: 'Do you charge per job, per lead, or per booking?',
        a: 'No. The plan is the only thing you pay. Bookings, referrals, customers and the CRM carry no extra fees.',
    },
    {
        q: 'Do homeowners pay anything?',
        a: 'No. Homeowners never pay a platform fee. They pay the pro directly for the agreed price.',
    },
    {
        q: 'Can I cancel mid-month?',
        a: "Yes. There is no contract and no lock-in. You can cancel at any time and you'll still have full access until the end of your billing period.",
    },
    {
        q: 'Refund policy?',
        a: 'Plans are billed by the App Store or Google Play, so refunds follow their rules. Ask them there.',
    },
    {
        q: 'What about the "2 pros per trade per area" rule?',
        a: 'We approve at most two pros per trade in each service area, so the work is not spread thin.',
    },
    {
        q: 'Can I use Hometown alongside Jobber or Housecall Pro?',
        a: 'Yes. There is no contract and nothing to move over. Try it next to what you use today and keep what works.',
    },
    {
        q: 'Do you take a cut of my jobs?',
        a: `No. Every dollar of the job goes to you. The subscription is the only money we take, and until ${FREE_UNTIL_LABEL} it is nothing.`,
    },
];

export default function PricingPageV2(): ReactElement {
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
                    eyebrow="Pricing"
                    title={<>We&rsquo;re Giving Away the Tools</>}
                    titleRest={<>They Don&rsquo;t Want You to Have!</>}
                    lead={
                        <>
                            After years of closed doors from government and corporate America, it&rsquo;s obvious, they
                            don&rsquo;t want service pros to be self-employed. They want them as employees, making rich
                            people, richer.
                        </>
                    }
                    note="No credit card · Homeowners are always free · Cancel anytime"
                />
                <PricingTier />
                <StoreTeaser />
                <FeatureMatrix />
                <ComparisonTable />
                <FaqSection />
                <FinalCta />
            </main>

            <FooterExtended />
            <HomieFloatingChat />
        </div>
    );
}

function FeatureMatrix() {
    return (
        <section className="py-24" aria-labelledby="matrix-title">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-3xl text-center">
                        <h2
                            id="matrix-title"
                            className="text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                        >
                            Everything that&rsquo;s included.
                        </h2>
                        <p className="mt-3 text-base text-muted-foreground">
                            Until {FREE_UNTIL_LABEL}, every account gets every feature on this list.
                        </p>
                    </div>
                </Reveal>

                <div className="mt-14 space-y-10">
                    {matrix.map((group, gi) => (
                        <Reveal key={group.group} delay={gi * 60}>
                            <div className="overflow-hidden rounded-2xl border border-border bg-card">
                                <div className="border-b border-border bg-card/60 px-6 py-3">
                                    <p className="text-xs font-semibold tracking-[0.16em] text-foreground uppercase">
                                        {group.group}
                                    </p>
                                </div>
                                <ul className="divide-y divide-border">
                                    {group.items.map((item) => (
                                        <li key={item.name} className="flex items-start gap-4 px-6 py-4">
                                            <span className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                                <Check className="h-3 w-3" aria-hidden="true" />
                                            </span>
                                            <div>
                                                <p className="text-sm font-medium text-foreground">{item.name}</p>
                                                {item.description && (
                                                    <p className="mt-0.5 text-sm leading-6 text-muted-foreground">
                                                        {item.description}
                                                    </p>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

function FaqSection() {
    return (
        <section className="py-24" aria-labelledby="pricing-faq-title">
            <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <h2
                        id="pricing-faq-title"
                        className="text-center text-3xl font-semibold tracking-tight text-foreground sm:text-4xl"
                    >
                        Pricing questions, answered.
                    </h2>
                </Reveal>
                <div className="mt-12 divide-y divide-border">
                    {pricingFaqs.map((faq, i) => (
                        <Reveal key={faq.q} delay={i * 40}>
                            <details className="group py-5">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-6 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-4 focus-visible:ring-offset-background focus-visible:outline-none">
                                    <span className="text-base font-medium text-foreground sm:text-lg">{faq.q}</span>
                                    <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-border text-muted-foreground transition-transform group-open:rotate-45">
                                        <span className="text-xl leading-none">+</span>
                                    </span>
                                </summary>
                                <p className="mt-3 pr-12 text-sm leading-7 text-muted-foreground">{faq.a}</p>
                            </details>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}

function FinalCta() {
    return (
        <section className="py-24" aria-labelledby="pricing-final-cta">
            <div className="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="relative overflow-hidden rounded-3xl bg-zinc-950 p-10 text-white sm:p-16 dark:border dark:border-border dark:bg-card">
                        <div className="relative z-10 mx-auto max-w-2xl text-center">
                            <h2 id="pricing-final-cta" className="text-3xl font-semibold tracking-tight sm:text-5xl">
                                Full access, free until {FREE_UNTIL_LABEL}.
                            </h2>
                            <p className="mt-4 text-base text-white/80">
                                No card to start, and you can cancel in the store at any time.
                            </p>
                            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                                <a
                                    href="/register"
                                    className="inline-flex items-center gap-2 rounded-full bg-white px-7 py-4 text-sm font-semibold text-zinc-950 transition-transform"
                                >
                                    Start free
                                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                                </a>
                                <a
                                    href="/how-it-works"
                                    className="inline-flex items-center gap-2 rounded-full border border-white/25 px-7 py-4 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                                >
                                    See how it works
                                </a>
                            </div>
                        </div>
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
