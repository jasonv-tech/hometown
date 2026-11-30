import type { ReactElement } from 'react';
import React, { useCallback, useEffect, useId, useRef, useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Picture } from '@/components/shared/Picture';
import type { Audience } from './AudienceToggle';
import { FEATURE_DECKS, sourcesOf, type Slide } from './featureDecks';

/** Brings the neighbours' screenshots in ahead, once the slider is near the screen. */
function usePreload(deckRef: React.RefObject<HTMLDivElement>, slides: Slide[], current: number): void {
    // Only the visible slide is mounted, so the next one's screenshot starts downloading the instant it is asked for
    // and lands a beat late. Fetch the neighbours ahead of time, two images and not the whole deck, and only once the
    // slider is near the screen: on the first paint they took the bandwidth the headline needed.
    const [near, setNear] = useState(false);
    useEffect(() => {
        const node = deckRef.current;
        if (node === null || near) return undefined;
        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    setNear(true);
                    observer.disconnect();
                }
            },
            { rootMargin: '600px 0px' },
        );
        observer.observe(node);
        return () => {
            observer.disconnect();
        };
    }, [near, deckRef]);
    useEffect(() => {
        if (!near) return;
        const count = slides.length;
        for (const i of [(current + 1) % count, (current - 1 + count) % count]) {
            const neighbour = slides[i];
            for (const src of neighbour ? sourcesOf(neighbour) : []) {
                const img = new Image();
                img.src = src.replace(/\.png$/, '.webp');
            }
        }
    }, [current, slides, near]);
}

/** A sideways swipe moves a slide; a tap, or a vertical scroll that grazed sideways, does not. */
function useSwipe(go: (next: number) => void, current: number) {
    const touchStartRef = useRef<number | null>(null);
    return {
        onTouchStart: (e: React.TouchEvent) => {
            touchStartRef.current = e.touches[0]?.clientX ?? null;
        },
        onTouchEnd: (e: React.TouchEvent) => {
            const start = touchStartRef.current;
            const end = e.changedTouches[0]?.clientX;
            touchStartRef.current = null;
            if (start === null || end === undefined) return;
            const delta = end - start;
            if (Math.abs(delta) > 50) go(delta < 0 ? current + 1 : current - 1);
        },
    };
}

interface CardProps {
    regionId: string;
    audience: Audience;
    slides: Slide[];
    slide: Slide;
    current: number;
    swipe: ReturnType<typeof useSwipe>;
}

/**
 * The card is near-black so a phone screenshot sits on it as an object rather than a pale rectangle pasted onto a
 * pale page, and so light and dark screens in the same deck read as one set.
 */
function SlideCard({ regionId, audience, slides, slide, current, swipe }: CardProps): ReactElement {
    return (
        <div
            id={regionId}
            aria-live="polite"
            className={cn('relative isolate overflow-hidden rounded-xl', 'bg-[#171717]')}
            {...swipe}
        >
            <div key={`${audience}-${String(current)}`} className={cn('grid items-end gap-0 lg:grid-cols-2')}>
                <div className="order-2 flex h-[400px] items-end justify-center sm:h-[460px] lg:order-1 lg:h-[560px]">
                    <SlideImage slide={slide} />
                </div>

                {/*
                 * Stacked, the copy is what changes height between slides, one line on some, a full welcome
                 * paragraph on others, and the card twitched every time. Reserving the tallest copy's room keeps
                 * it still. Side by side, the media column sets the height.
                 */}
                <div className="order-1 min-h-[26rem] px-7 pt-10 pb-6 sm:min-h-[23rem] sm:px-12 lg:order-2 lg:min-h-0 lg:py-16 lg:pr-14">
                    <p className="text-sm font-semibold tracking-[0.2em] text-teal-400 uppercase">
                        {slide.eyebrow ?? `${String(current + 1)} / ${String(slides.length)}`}
                    </p>
                    <h3 className="mt-3 text-2xl leading-snug font-semibold tracking-tight text-white sm:text-3xl">
                        {slide.title}
                    </h3>
                    {slide.body.map((paragraph) => (
                        <p key={paragraph} className="mt-4 max-w-md text-base leading-relaxed text-white/70 sm:text-lg">
                            {paragraph}
                        </p>
                    ))}
                </div>
            </div>
        </div>
    );
}

/**
 * Controls live under the card rather than floating over it: overlaid arrows would land on the phone on a narrow
 * screen. The arrow keys move the slides from any of them.
 */
function Controls({
    slides,
    current,
    go,
    regionId,
}: {
    slides: Slide[];
    current: number;
    go: (n: number) => void;
    regionId: string;
}): ReactElement {
    const onKeyDown = (e: React.KeyboardEvent): void => {
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            go(current - 1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            go(current + 1);
        }
    };
    return (
        <div
            role="toolbar"
            aria-label="Slides"
            className="mt-6 flex items-center justify-center gap-4"
            onKeyDown={onKeyDown}
        >
            <SliderButton
                direction="prev"
                onClick={() => {
                    go(current - 1);
                }}
                controls={regionId}
            />
            <div className="flex items-center gap-2">
                {slides.map((s, i) => (
                    <button
                        key={s.title}
                        type="button"
                        onClick={() => {
                            go(i);
                        }}
                        aria-label={`Go to slide ${String(i + 1)}: ${s.title}`}
                        aria-current={i === current}
                        className={cn(
                            'h-2 rounded-full transition-[width,background-color] duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]',
                            'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                            i === current
                                ? 'w-8 bg-foreground'
                                : 'w-2 bg-muted-foreground/40 hover:bg-muted-foreground/70',
                        )}
                    />
                ))}
            </div>
            <SliderButton
                direction="next"
                onClick={() => {
                    go(current + 1);
                }}
                controls={regionId}
            />
        </div>
    );
}

/**
 * A slider that actually works. What it replaces was an overflow-x list with the scrollbar hidden and no controls at
 * all, content visibly cut off at the right edge with no way to reach it on a desktop mouse, no keyboard access, and no
 * relation to the audience choice above it. More in docs/internal/audit/FeatureSlider.tsx.md.
 */
export function FeatureSlider({ audience }: { audience: Audience }): ReactElement {
    const slides = FEATURE_DECKS[audience];
    const [index, setIndex] = useState(0);
    const [deckShown, setDeckShown] = useState(audience);
    const regionId = useId();
    const deckRef = useRef<HTMLDivElement>(null);

    // Switching audience swaps the whole deck, so start it at the top. This resets during render rather than in an
    // effect on purpose. More in docs/internal/audit/FeatureSlider.tsx.md.
    if (deckShown !== audience) {
        setDeckShown(audience);
        setIndex(0);
    }

    // Belt and braces: whatever happens to `index`, it can only ever point at a slide that exists.
    const current = Math.min(index, slides.length - 1);
    const slide = slides[current] ?? slides[0];

    const go = useCallback(
        (next: number) => {
            const count = slides.length;
            setIndex(((next % count) + count) % count);
        },
        [slides.length],
    );
    const swipe = useSwipe(go, current);
    usePreload(deckRef, slides, current);

    return (
        <section ref={deckRef} className="mt-10" aria-roledescription="carousel" aria-label="Product highlights">
            <SlideCard
                regionId={regionId}
                audience={audience}
                slides={slides}
                slide={slide}
                current={current}
                swipe={swipe}
            />
            <Controls slides={slides} current={current} go={go} regionId={regionId} />
        </section>
    );
}

/**
 * The before → after pair, or a single screen. Every screen is anchored to the bottom edge of the card and sized by
 * height, never cropped: these shots are not all the same aspect ratio, and squaring one off would cut away the UI it
 * exists to show.
 */
function SlideImage({ slide }: { slide: Slide }): ReactElement {
    const frame =
        'h-full w-auto max-w-full self-end rounded-t-[1.75rem] object-contain object-top ring-1 ring-white/10';

    if (typeof slide.image === 'string') {
        return <Picture src={slide.image} alt={slide.alt} loading="lazy" decoding="async" className={frame} />;
    }

    return (
        <div className="flex h-full max-w-full items-end justify-center gap-3 px-4 sm:gap-5">
            <Picture
                src={slide.image.before}
                alt={slide.alt}
                loading="lazy"
                decoding="async"
                className={cn(frame, 'min-w-0')}
            />
            <Picture src={slide.image.after} alt="" loading="lazy" decoding="async" className={cn(frame, 'min-w-0')} />
        </div>
    );
}

function SliderButton({
    direction,
    onClick,
    controls,
}: {
    direction: 'prev' | 'next';
    onClick: () => void;
    controls: string;
}): ReactElement {
    const Icon = direction === 'prev' ? ChevronLeft : ChevronRight;
    return (
        <button
            type="button"
            onClick={onClick}
            aria-controls={controls}
            aria-label={direction === 'prev' ? 'Previous highlight' : 'Next highlight'}
            className={cn(
                'flex h-11 w-11 shrink-0 items-center justify-center rounded-full',
                'border border-border bg-card text-foreground shadow-[var(--surface-highlight),0_1px_2px_rgb(9_9_11/0.06)] transition-[transform,background-color] duration-300',
                'hover:bg-muted',
                'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
            )}
        >
            <Icon className="h-5 w-5" aria-hidden="true" />
        </button>
    );
}
