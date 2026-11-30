import type { ReactElement } from 'react';
import { Star, X } from 'lucide-react';
import { GOOGLE_REVIEWS_URL, REVIEW_SUMMARY, FEATURED_REVIEWS, type FeaturedReview } from '@/data/reviewsData';

interface ReviewsModalProps {
    onClose: () => void;
}

const palette = [
    'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-200',
    'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200',
    'bg-muted text-orange-700 dark:bg-amber-900/40 dark:text-amber-200',
    'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-200',
    'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-200',
];

function getReviewInitials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 1)
        .map((p) => p[0])
        .join('')
        .toUpperCase();
}

function getReviewAvatarColors(name: string): string {
    return palette[name.split('').reduce((s, c) => s + c.charCodeAt(0), 0) % palette.length] ?? '';
}

// Only numbers that stand up: the Google rating and its count.
const STATS = [
    { value: REVIEW_SUMMARY.rating.toFixed(1), label: 'Google rating' },
    { value: String(REVIEW_SUMMARY.total), label: 'Google reviews' },
];

const PROMISES = [
    {
        title: 'Verified by our team',
        desc: 'A person on our team verifies each pro before customers can book them.',
    },
    {
        title: 'Ratings from real bookings',
        desc: 'Ratings on each pro come from customers who booked them here.',
    },
    { title: 'Support from our team', desc: 'A person answers if anything comes up.' },
];

const STEPS = [
    { step: '1', title: 'Describe the job', desc: 'Tell Homie what you need in the chat.' },
    {
        step: '2',
        title: 'Get a price and times',
        desc: 'Homie gives you a price range and the open times of a pro our team has verified.',
    },
    {
        step: '3',
        title: 'Book and pay your pro',
        desc: 'Pick a time. You pay your pro directly.',
    },
];

function ModalHeader({ onClose }: { onClose: () => void }): ReactElement {
    return (
        <div className="relative border-b border-border px-5 pt-5 pb-4">
            <button
                type="button"
                onClick={onClose}
                className="absolute top-4 right-4 rounded-lg p-1.5 text-muted-foreground transition-all hover:bg-muted hover:text-foreground"
                aria-label="Close"
            >
                <X className="h-4 w-4" />
            </button>
            <div className="flex items-center gap-3">
                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary">
                    <Star className="h-6 w-6 text-primary-foreground" aria-hidden="true" />
                </div>
                <div>
                    <h2 className="text-lg font-bold text-foreground">Hometown Workforce</h2>
                    <div className="mt-0.5 flex items-center gap-2">
                        <span className="text-xs text-primary">★★★★★</span>
                        <span className="text-xs text-muted-foreground">
                            {REVIEW_SUMMARY.rating.toFixed(1)} · {REVIEW_SUMMARY.total} Google reviews
                        </span>
                    </div>
                </div>
            </div>
        </div>
    );
}

function Trust(): ReactElement {
    return (
        <>
            <p className="text-sm leading-relaxed text-muted-foreground">
                When you book with us, we match you with a local pro our team has verified, and our team is here if
                anything goes wrong.
            </p>
            <div className="grid grid-cols-2 gap-2">
                {STATS.map((stat) => (
                    <div key={stat.label} className="rounded-lg bg-muted p-2.5 text-center">
                        <div className="text-sm font-bold text-foreground">{stat.value}</div>
                        <div className="mt-0.5 text-xs text-muted-foreground">{stat.label}</div>
                    </div>
                ))}
            </div>

            <div className="space-y-2">
                {PROMISES.map((item) => (
                    <div key={item.title} className="flex items-start gap-2.5 py-2">
                        <div className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-muted">
                            <svg
                                className="h-3 w-3 text-foreground"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                strokeWidth={3}
                                aria-hidden="true"
                            >
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        </div>
                        <div>
                            <div className="text-sm font-medium text-foreground">{item.title}</div>
                            <div className="text-xs leading-relaxed text-muted-foreground">{item.desc}</div>
                        </div>
                    </div>
                ))}
            </div>
        </>
    );
}

function ReviewLink({ review }: { review: FeaturedReview }): ReactElement {
    return (
        <a
            href={review.reviewUrl || GOOGLE_REVIEWS_URL}
            target="_blank"
            rel="noopener noreferrer"
            className="block rounded-xl border border-border bg-muted/50 p-3 transition-all hover:bg-muted"
        >
            <div className="mb-1.5 flex items-center gap-2.5">
                {review.profilePhotoUrl ? (
                    <img
                        src={review.profilePhotoUrl}
                        alt={review.name}
                        className="h-8 w-8 rounded-full border border-border object-cover"
                    />
                ) : (
                    <div
                        className={`flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold ${getReviewAvatarColors(review.name)}`}
                    >
                        {getReviewInitials(review.name)}
                    </div>
                )}
                <div className="min-w-0 flex-1">
                    <strong className="block truncate text-xs text-foreground">{review.name}</strong>
                    <div className="flex items-center gap-1.5">
                        <span className="text-xs text-primary">★★★★★</span>
                        <span className="text-xs text-muted-foreground">{review.date}</span>
                    </div>
                </div>
            </div>
            <p className="line-clamp-2 text-xs leading-relaxed text-muted-foreground">{review.quote}</p>
        </a>
    );
}

function GoogleReviews(): ReactElement {
    return (
        <div className="border-t border-border pt-4">
            <div className="mb-3 flex items-center justify-between">
                <h3 className="text-sm font-semibold text-foreground">Google reviews</h3>
                <a
                    href={GOOGLE_REVIEWS_URL}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-xs font-medium text-foreground transition-all hover:text-foreground/80"
                >
                    See all →
                </a>
            </div>
            <div className="space-y-2.5">
                {FEATURED_REVIEWS.slice(0, 4).map((review) => (
                    <ReviewLink key={review.name} review={review} />
                ))}
            </div>
        </div>
    );
}

function Steps(): ReactElement {
    return (
        <div className="border-t border-border pt-4">
            <h3 className="mb-3 text-sm font-semibold text-foreground">How it works</h3>
            <div className="space-y-3">
                {STEPS.map((s) => (
                    <div key={s.step} className="flex items-start gap-3">
                        <div className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold text-foreground">
                            {s.step}
                        </div>
                        <div>
                            <div className="text-sm font-medium text-foreground">{s.title}</div>
                            <div className="text-xs text-muted-foreground">{s.desc}</div>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}

export function ReviewsModal({ onClose }: ReviewsModalProps): ReactElement {
    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label="Reviews and trust"
            className="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto p-3 sm:p-4"
        >
            {/* A click beside the card closes it, as the X does. */}
            <button
                type="button"
                aria-label="Close"
                tabIndex={-1}
                className="fixed inset-0 bg-black/40"
                onClick={onClose}
            />
            <div className="animate-slideUp relative my-4 w-full max-w-md overflow-hidden rounded-2xl border border-border bg-card shadow-md">
                <ModalHeader onClose={onClose} />
                <div className="max-h-[65vh] space-y-5 overflow-y-auto px-5 py-4">
                    <Trust />
                    <GoogleReviews />
                    <Steps />
                </div>

                <div className="border-t border-border px-5 py-4">
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-full rounded-xl bg-primary py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C]"
                    >
                        Got it
                    </button>
                </div>
            </div>
        </div>
    );
}
