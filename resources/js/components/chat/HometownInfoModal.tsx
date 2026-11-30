import type { ReactElement } from 'react';
import { X, Star, MapPin, ShieldCheck, ArrowRight } from 'lucide-react';
import { FEATURED_REVIEWS, REVIEW_SUMMARY, GOOGLE_REVIEWS_URL, type FeaturedReview } from '@/data/reviewsData';

interface Props {
    open: boolean;
    onClose: () => void;
}

/**
 * A friendly "What is Hometown Workforce?" bottom-sheet / modal shown when the user taps the "Hometown Workforce"
 * mention inside any AI chat bubble. It covers the essentials, what the service is, how it works in three steps, and a
 * handful of verified reviews, without pulling in the full marketing site.
 */
const FIVE = [1, 2, 3, 4, 5];

const STEPS = [
    'Tell us what you need, in plain English, with a photo if it helps.',
    'We match you with a trusted local pro and propose a time that fits.',
    'Confirm the booking, chat with your pro, pay after the job is done.',
];

function Header({ onClose }: { onClose: () => void }): ReactElement {
    return (
        <div className="relative border-b border-border px-6 pt-6 pb-5">
            <button
                type="button"
                onClick={onClose}
                aria-label="Close"
                className="absolute top-3 right-3 flex h-9 w-9 items-center justify-center rounded-full text-muted-foreground transition hover:bg-muted hover:text-foreground"
            >
                <X className="h-4 w-4" />
            </button>
            <div className="flex items-center gap-3">
                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-muted">
                    {/* Inline mark, the same SVG as the sidebar logo, so no asset can 404. */}
                    <Star className="h-6 w-6 text-foreground" aria-hidden />
                </div>
                <div>
                    <p className="text-base font-semibold text-foreground">Hometown Workforce</p>
                    <p className="text-xs text-muted-foreground">Local Mom &amp; Pop pros, one chat away.</p>
                </div>
            </div>
            <div className="mt-4 flex flex-wrap items-center gap-4 text-xs text-muted-foreground">
                <span className="inline-flex items-center gap-1">
                    <Star className="h-3.5 w-3.5 fill-primary text-primary" />
                    <strong className="text-foreground">{REVIEW_SUMMARY.rating.toFixed(1)}</strong>
                    <a
                        href={GOOGLE_REVIEWS_URL}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="underline-offset-2 hover:underline"
                    >
                        {REVIEW_SUMMARY.total} reviews on Google
                    </a>
                </span>
                <span className="inline-flex items-center gap-1">
                    <MapPin className="h-3.5 w-3.5" /> Serving your neighborhood
                </span>
                <span className="inline-flex items-center gap-1">
                    <ShieldCheck className="h-3.5 w-3.5" /> Vetted pros
                </span>
            </div>
        </div>
    );
}

function HowItWorks(): ReactElement {
    return (
        <section>
            <h3 className="mb-2 text-sm font-semibold text-foreground">How it works</h3>
            <ol className="space-y-2 text-sm text-muted-foreground">
                {STEPS.map((step, i) => (
                    <li key={step} className="flex gap-3">
                        <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-muted text-[11px] font-semibold text-foreground">
                            {i + 1}
                        </span>
                        {step}
                    </li>
                ))}
            </ol>
        </section>
    );
}

function Neighbors({ reviews }: { reviews: readonly FeaturedReview[] }): ReactElement {
    return (
        <section>
            <div className="mb-2 flex items-center justify-between">
                <h3 className="text-sm font-semibold text-foreground">What neighbors say</h3>
                <a
                    href={GOOGLE_REVIEWS_URL}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-0.5 text-xs font-medium text-foreground underline-offset-2 hover:underline"
                >
                    See all <ArrowRight className="h-3 w-3" />
                </a>
            </div>
            <ul className="space-y-3">
                {reviews.map((r) => (
                    <li
                        key={`${r.name}-${r.quote.slice(0, 24)}`}
                        className="rounded-xl border border-border bg-muted/30 p-3"
                    >
                        <div className="flex items-center gap-2 text-xs font-semibold text-foreground">
                            <span>{r.name}</span>
                            <span className="flex items-center gap-0.5 text-warning-ink">
                                {FIVE.map((n) => (
                                    <Star key={n} className="h-3 w-3 fill-current" />
                                ))}
                            </span>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">{r.quote}</p>
                    </li>
                ))}
            </ul>
        </section>
    );
}

export default function HometownInfoModal({ open, onClose }: Props): ReactElement | null {
    if (!open) return null;

    const topReviews = FEATURED_REVIEWS.slice(0, 4);

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label="About Hometown Workforce"
            className="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
        >
            {/* A click beside the sheet closes it, as the X does. */}
            <button
                type="button"
                aria-label="Close"
                tabIndex={-1}
                className="absolute inset-0 bg-black/60"
                onClick={onClose}
            />
            <div className="relative max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-3xl border border-border bg-card shadow-md sm:rounded-3xl">
                <Header onClose={onClose} />

                <div className="space-y-3 px-6 py-6">
                    <HowItWorks />

                    {topReviews.length > 0 ? <Neighbors reviews={topReviews} /> : null}

                    <div className="flex flex-col gap-2 sm:flex-row">
                        <a
                            href="/about"
                            className="inline-flex flex-1 items-center justify-center rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-foreground transition hover:bg-muted"
                        >
                            About Hometown
                        </a>
                        <button
                            type="button"
                            onClick={onClose}
                            className="inline-flex flex-1 items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:bg-[#D3AA2C]"
                        >
                            Keep chatting
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
