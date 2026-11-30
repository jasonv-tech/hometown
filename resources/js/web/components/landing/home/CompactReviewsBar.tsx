import type { ReactElement } from 'react';
import { FEATURED_REVIEWS, GOOGLE_REVIEWS_URL, REVIEW_SUMMARY } from '@/data/reviewsData';

/** The Google rating and a strip of short reviews under the hero's chat box. */
export function CompactReviewsBar({ onOpenFull }: { onOpenFull: () => void }): ReactElement {
    return (
        <div className="rounded-2xl border border-border/70 bg-card px-3 py-2.5 shadow-[var(--surface-highlight),var(--shadow-tile)] sm:px-4 sm:py-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
                    <span className="font-semibold text-foreground">Google reviews</span>
                    <span className="inline-flex items-center rounded-full border border-border bg-muted px-2 py-0.5 text-xs font-semibold text-warning-ink">
                        {REVIEW_SUMMARY.rating.toFixed(1)} &#9733;
                    </span>
                    <span className="text-xs text-muted-foreground">{REVIEW_SUMMARY.total} reviews</span>
                </div>
                <button
                    type="button"
                    onClick={onOpenFull}
                    className="text-xs font-semibold text-foreground transition-all hover:text-foreground/80"
                >
                    Open full view
                </button>
            </div>
            <div className="mt-2 flex snap-x snap-mandatory gap-2 overflow-x-auto pb-1">
                {FEATURED_REVIEWS.map((review) => (
                    <a
                        key={review.name}
                        href={review.reviewUrl || GOOGLE_REVIEWS_URL}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="group max-w-[340px] min-w-[260px] snap-start rounded-xl border border-border/70 bg-muted/40 px-3 py-2.5 transition-colors duration-200 hover:border-border hover:bg-muted sm:min-w-[320px] lg:min-w-[340px]"
                    >
                        <div className="flex min-w-0 items-start gap-3">
                            {review.profilePhotoUrl ? (
                                <img
                                    src={review.profilePhotoUrl}
                                    alt={review.name}
                                    className="h-9 w-9 flex-shrink-0 rounded-full border border-border/60 object-cover"
                                />
                            ) : (
                                <div className="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full border border-border/60 bg-muted text-xs font-semibold text-foreground">
                                    {(review.name.trim()[0] ?? '').toUpperCase()}
                                </div>
                            )}
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-semibold text-foreground">{review.name}</p>
                                <div
                                    className="mt-0.5 flex gap-0.5 text-xs leading-none text-warning"
                                    aria-label="5 out of 5 stars"
                                >
                                    &#9733;&#9733;&#9733;&#9733;&#9733;
                                </div>
                                <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-muted-foreground">
                                    {review.quote}
                                </p>
                            </div>
                        </div>
                    </a>
                ))}
            </div>
        </div>
    );
}
