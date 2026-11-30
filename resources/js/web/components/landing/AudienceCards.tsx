import type { ReactElement } from 'react';
import React from 'react';
import { ArrowRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Picture } from '@/components/shared/Picture';
import type { Audience } from './AudienceToggle';

/**
 * The two cards above the slider, with copy and art from the business owner, kept word for word. Choosing a card
 * switches the slider below it. The photos come straight out of the owner's mockup, trimmed inside the card border so
 * no stray letter or edge came with them. More in docs/internal/audit/AudienceCards.tsx.md.
 */
const AUDIENCE_CARDS: Record<
    Audience,
    { kicker: string; name: string; body: string; cta: string; photo: string; alt: string }
> = {
    contractor: {
        kicker: 'I AM A',
        name: 'SERVICE PRO',
        body: 'Manage your business, get more jobs, and grow on your own terms.',
        cta: "I'M A SERVICE PRO",
        photo: '/images/landing/audience-service-pro.png',
        alt: 'A service pro standing at the open back of his work van',
    },
    homeowner: {
        kicker: 'I AM A',
        name: 'CONSUMER',
        body: 'Find trusted pros, get pricing, and book the easiest way possible.',
        cta: "I'M A CONSUMER",
        photo: '/images/landing/audience-consumer.png',
        alt: 'A homeowner booking a job on her phone',
    },
};

/** Blue for the pro side and green for the consumer side, as the mockup has them. Literal classes, so Tailwind keeps them. */
const COLORS: Record<Audience, { active: string; name: string; button: string }> = {
    contractor: {
        active: 'border-blue-600 shadow-[var(--surface-highlight),var(--shadow-pop)] ring-1 ring-blue-600',
        name: 'text-blue-700 dark:text-blue-400',
        button: 'bg-blue-600',
    },
    homeowner: {
        active: 'border-green-700 shadow-[var(--surface-highlight),var(--shadow-pop)] ring-1 ring-green-700',
        name: 'text-green-800 dark:text-green-400',
        button: 'bg-green-700',
    },
};

const OPTIONS: Audience[] = ['contractor', 'homeowner'];

function AudienceCard({
    audience,
    active,
    onChoose,
    onKeyDown,
}: {
    audience: Audience;
    active: boolean;
    onChoose: () => void;
    onKeyDown: (e: React.KeyboardEvent) => void;
}): ReactElement {
    const card = AUDIENCE_CARDS[audience];
    const colors = COLORS[audience];
    return (
        <button
            type="button"
            role="radio"
            aria-checked={active}
            // Standard radio-group behaviour: one tab stop, arrows move inside.
            tabIndex={active ? 0 : -1}
            onClick={onChoose}
            onKeyDown={onKeyDown}
            className={cn(
                'group relative isolate min-h-[15rem] overflow-hidden rounded-3xl border bg-card text-left shadow-[var(--surface-highlight),var(--shadow-tile)] transition-[border-color,box-shadow,transform] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] sm:min-h-[17rem]',
                'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                active
                    ? colors.active
                    : 'border-border/80 hover:border-foreground/25 hover:shadow-[var(--surface-highlight),var(--shadow-tile-hover)]',
            )}
        >
            {/* The photo bleeds off the right edge behind the copy, the way he laid it out. */}
            <Picture
                src={card.photo}
                alt={card.alt}
                aria-hidden="true"
                loading="lazy"
                decoding="async"
                className="pointer-events-none absolute inset-y-0 left-[50%] -z-10 hidden h-full w-auto max-w-none transition-transform duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] sm:block dark:opacity-80"
            />
            <span className="relative flex h-full flex-col items-start p-6 sm:w-[58%] sm:p-8">
                <span className="text-xs font-semibold tracking-[0.18em] text-muted-foreground">{card.kicker}</span>
                <span
                    className={cn('mt-1 font-display text-3xl font-bold tracking-[-0.025em] sm:text-4xl', colors.name)}
                >
                    {card.name}
                </span>
                <span className="mt-3 mb-6 text-base leading-relaxed text-muted-foreground">{card.body}</span>
                {/* A span, not a nested button: the whole card is already the control. */}
                <span
                    className={cn(
                        'mt-auto flex h-12 w-full items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.2)] transition-[filter]',
                        'group-hover:brightness-110',
                        colors.button,
                        !active && 'opacity-90',
                    )}
                >
                    {card.cta}
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </span>
            </span>
        </button>
    );
}

export function AudienceCards({
    value,
    onChange,
    className,
}: {
    value: Audience;
    onChange: (next: Audience) => void;
    className?: string;
}): ReactElement {
    const onKeyDown = (e: React.KeyboardEvent): void => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        onChange(value === 'contractor' ? 'homeowner' : 'contractor');
    };

    return (
        <div role="radiogroup" aria-label="Choose who you are" className={cn('grid gap-5 sm:grid-cols-2', className)}>
            {OPTIONS.map((a) => (
                <AudienceCard
                    key={a}
                    audience={a}
                    active={value === a}
                    onChoose={() => {
                        onChange(a);
                    }}
                    onKeyDown={onKeyDown}
                />
            ))}
        </div>
    );
}
