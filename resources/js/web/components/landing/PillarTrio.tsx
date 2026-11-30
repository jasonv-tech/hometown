import type { ReactElement } from 'react';
import { Star, ClipboardList, Users, ArrowRight } from 'lucide-react';
import { Section, SectionHeading } from './Section';

interface Pillar {
    icon: React.ReactNode;
    eyebrow: string;
    title: string;
    body: string;
    href: string;
    ctaLabel: string;
}

const pillars: Pillar[] = [
    {
        icon: <Star className="h-6 w-6" aria-hidden="true" />,
        eyebrow: 'Scheduling',
        title: 'Books your jobs while you’re on the tools.',
        body: 'Customers describe what they need, with a picture if they have one. Homie gives them a price range and books a time you have open.',
        href: '/how-it-works#ai',
        ctaLabel: 'See how scheduling works',
    },
    {
        icon: <ClipboardList className="h-6 w-6" aria-hidden="true" />,
        eyebrow: 'CRM for solo pros',
        title: 'A business management suite built for one-person shops.',
        body: 'Quotes, invoices, customer chat, reviews and your calendar, made for the pro who works alone.',
        href: '/how-it-works#crm',
        ctaLabel: 'See the CRM',
    },
    {
        icon: <Users className="h-6 w-6" aria-hidden="true" />,
        eyebrow: 'Pro network',
        title: 'A network where solo pros help each other succeed.',
        body: 'Pass jobs you can’t take to verified pros nearby, and take theirs when you have room. Each referral notes the commission you agreed on.',
        href: '/how-it-works#network',
        ctaLabel: 'Meet the network',
    },
];

export function PillarTrio(): ReactElement {
    return (
        <Section labelledBy="pillars-title" width="wide">
            <SectionHeading
                id="pillars-title"
                eyebrow="What is in the app"
                title="Built for the pro doing it all."
                lede="Homie books your jobs, and the CRM keeps your quotes and invoices."
            />

            <div className="mt-12 grid gap-5 sm:mt-16 lg:grid-cols-3">
                {pillars.map((p, i) => (
                    <div key={p.eyebrow} className={` reveal-delay-${String(i + 1)}`}>
                        <a
                            href={p.href}
                            className="lift group relative flex h-full flex-col rounded-3xl border border-border/80 bg-card p-8 shadow-[var(--surface-highlight),var(--shadow-tile)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span className="mb-7 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-foreground text-background shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_10px_24px_-12px_rgb(9_9_11/0.55)] transition-transform duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:-rotate-6">
                                {p.icon}
                            </span>
                            <p className="text-xs font-semibold tracking-[0.14em] text-muted-foreground uppercase">
                                {p.eyebrow}
                            </p>
                            <h3 className="mt-2 font-display text-2xl font-semibold tracking-tight text-foreground">
                                {p.title}
                            </h3>
                            <p className="mt-4 text-sm leading-6 text-muted-foreground">{p.body}</p>
                            <span className="mt-auto inline-flex items-center gap-2 pt-8 text-sm font-semibold text-foreground">
                                {p.ctaLabel}
                                <ArrowRight className="h-4 w-4 transition-transform duration-300" aria-hidden="true" />
                            </span>
                        </a>
                    </div>
                ))}
            </div>
        </Section>
    );
}
