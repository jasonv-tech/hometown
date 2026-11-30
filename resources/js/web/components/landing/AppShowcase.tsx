import type { ReactElement } from 'react';
import { Reveal } from '@/components/shared/Reveal';
import { FeatureSlider } from './FeatureSlider';
import { AudienceCards } from './AudienceCards';
import type { Audience } from './AudienceToggle';

const PLAY_URL = 'https://play.google.com/store/apps/details?id=com.hometown.wfskills';
const APP_STORE_URL = 'https://apps.apple.com/us/app/hometown-workforce/id6752311448';

/**
 * The section the owner drew: the headline, two audience cards, and the slider the cards drive. More in
 * docs/internal/audit/AppShowcase.tsx.md.
 */
export function AppShowcase({
    audience = 'contractor',
    onAudienceChange,
}: {
    audience?: Audience;
    onAudienceChange?: (next: Audience) => void;
}): ReactElement {
    return (
        <section
            className="relative overflow-hidden border-y border-border/70 bg-card/40 py-16 sm:py-24"
            aria-labelledby="app-showcase-title"
        >
            <div className="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="mx-auto max-w-4xl text-center">
                        {/* The owner's headline, with its one misspelling ("solor") fixed, the only edit asked for. */}
                        <h2
                            id="app-showcase-title"
                            className="text-3xl leading-[1.1] font-semibold tracking-[-0.025em] sm:text-[2.75rem]"
                        >
                            Join the fastest growing network of solo service pros in America{' '}
                            <span className="mt-3 block text-lg font-medium tracking-normal text-muted-foreground sm:text-xl">
                                (now available all around the world)
                            </span>
                        </h2>
                        <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                            <a
                                href={PLAY_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Get it on Google Play"
                                className="transition-transform duration-300"
                            >
                                <img
                                    src="/images/gplay.png"
                                    alt="Get it on Google Play"
                                    width={646}
                                    height={250}
                                    loading="lazy"
                                    decoding="async"
                                    className="h-12 w-auto"
                                />
                            </a>
                            <a
                                href={APP_STORE_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Download on the App Store"
                                className="transition-transform duration-300"
                            >
                                <img
                                    src="/images/appstore.png"
                                    alt="Download on the App Store"
                                    width={647}
                                    height={251}
                                    loading="lazy"
                                    decoding="async"
                                    className="h-12 w-auto"
                                />
                            </a>
                        </div>
                    </div>
                </Reveal>

                <Reveal delay={80}>
                    <AudienceCards value={audience} onChange={(next) => onAudienceChange?.(next)} className="mt-12" />
                </Reveal>

                <Reveal delay={140}>
                    <FeatureSlider audience={audience} />
                </Reveal>
            </div>
        </section>
    );
}
