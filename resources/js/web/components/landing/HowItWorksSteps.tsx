import type React from 'react';
import { cn } from '@/lib/utils';
import { Section, SectionHeading } from './Section';

export interface Step {
    n: string;
    icon: React.ReactNode;
    title: string;
    body: string;
}

/**
 * The numbered steps of "How it works", for either audience: one card per step,
 * joined on a wide screen by a line that runs from the first number to the last.
 */
export function HowItWorksSteps({
    id,
    eyebrow,
    title,
    lede,
    steps,
    footnote,
}: {
    id: string;
    eyebrow: string;
    title: string;
    lede: string;
    steps: Step[];
    footnote?: string;
}): React.ReactElement {
    const columns = steps.length === 4 ? 'md:grid-cols-2 lg:grid-cols-4' : 'md:grid-cols-3';
    return (
        <Section id={id} labelledBy={`${id}-title`} width={steps.length === 4 ? 'wide' : 'default'}>
            <SectionHeading id={`${id}-title`} eyebrow={eyebrow} title={title} lede={lede} />

            <div className="relative mt-12 sm:mt-16">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute top-[2.6rem] right-[8%] left-[8%] hidden h-px bg-border lg:block"
                />
                <ol className={cn('relative grid gap-5', columns)}>
                    {steps.map((step, i) => (
                        <li key={step.n} className={`reveal reveal-delay-${String(Math.min(i + 1, 3))}`}>
                            <div className="lift group relative h-full rounded-3xl border border-border/80 bg-card p-7 shadow-[var(--surface-highlight),var(--shadow-tile)]">
                                <div className="flex items-center justify-between">
                                    <span className="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-foreground text-background shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_10px_24px_-12px_rgb(9_9_11/0.55)] transition-transform duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]">
                                        {step.icon}
                                    </span>
                                    <span className="font-mono text-xs font-medium tracking-wider text-muted-foreground">
                                        {step.n}
                                    </span>
                                </div>
                                <h3 className="mt-6 font-display text-xl font-semibold tracking-tight text-foreground">
                                    {step.title}
                                </h3>
                                <p className="mt-3 text-sm leading-6 text-muted-foreground">{step.body}</p>
                            </div>
                        </li>
                    ))}
                </ol>
            </div>

            {footnote === undefined ? null : (
                <p className="mt-10 text-center text-sm text-muted-foreground">{footnote}</p>
            )}
        </Section>
    );
}
