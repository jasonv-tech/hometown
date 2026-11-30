import type { ReactElement } from 'react';
import React, { useEffect, useRef, useState } from 'react';

interface Review {
    name: string;
    author_url: string | null;
    photo_url: string | null;
    rating: number;
    text: string;
    when: string;
    review_url: string | null;
}

interface Reviews {
    reviews: Review[];
    rating: number | null;
    total: number;
    maps_url: string | null;
}

const TRUNCATE_AT = 160;

// Inline Google "G" logo SVG with official colors
function GoogleLogo() {
    return (
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-label="Google">
            <path
                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                fill="#4285F4"
            />
            <path
                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                fill="#34A853"
            />
            <path
                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"
                fill="#FBBC05"
            />
            <path
                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                fill="#EA4335"
            />
        </svg>
    );
}

function Stars({ rating }: { rating: number }) {
    return (
        <span className="text-sm text-warning-ink" aria-label={`${String(rating)} out of 5 stars`}>
            {'★'.repeat(rating)}
            <span className="text-border">{'★'.repeat(Math.max(0, 5 - rating))}</span>
        </span>
    );
}

function ReviewCard({ review }: { review: Review }) {
    const [open, setOpen] = useState(false);
    const long = review.text.length > TRUNCATE_AT;
    const text = open || !long ? review.text : `${review.text.slice(0, TRUNCATE_AT).trimEnd()}…`;
    const author =
        review.author_url === null ? (
            review.name
        ) : (
            <a href={review.author_url} target="_blank" rel="noopener noreferrer" className="hover:underline">
                {review.name}
            </a>
        );

    return (
        <article className="flex h-full flex-col gap-3 rounded-lg border border-border bg-background p-5">
            <div className="flex items-center gap-3">
                {review.photo_url !== null && (
                    <img
                        src={review.photo_url}
                        alt=""
                        width={36}
                        height={36}
                        loading="lazy"
                        referrerPolicy="no-referrer"
                        className="size-9 rounded-full"
                    />
                )}
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-foreground">{author}</p>
                    <p className="text-xs text-muted-foreground">{review.when}</p>
                </div>
            </div>
            <Stars rating={review.rating} />
            <p className="text-sm text-foreground">{text}</p>
            {long && (
                <button
                    type="button"
                    onClick={() => {
                        setOpen(!open);
                    }}
                    className="self-start text-sm font-medium text-foreground underline"
                >
                    {open ? 'Show less' : 'Read more'}
                </button>
            )}
        </article>
    );
}

/** Hometown's Google rating and the reviews Google picks, loaded when the section scrolls into view. */
export default function GoogleReviewsSection({
    embedded = false,
}: {
    autoPlay?: boolean;
    embedded?: boolean;
}): ReactElement {
    const anchorRef = useRef<HTMLDivElement | null>(null);
    const [data, setData] = useState<Reviews | null>(null);

    useEffect(() => {
        const node = anchorRef.current;
        if (node === null) return;
        const observer = new IntersectionObserver(
            (entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) return;
                observer.disconnect();
                void fetch('/api/public/google-reviews', { headers: { Accept: 'application/json' } })
                    .then((res) => (res.ok ? (res.json() as Promise<Reviews>) : null))
                    .then(setData)
                    .catch(() => {
                        setData(null);
                    });
            },
            { rootMargin: '200px' },
        );
        observer.observe(node);
        return () => {
            observer.disconnect();
        };
    }, []);

    const empty = data === null || data.reviews.length === 0;

    return (
        <div ref={anchorRef}>
            {!empty && (
                <Wrapper embedded={embedded}>
                    <div className="mb-8 flex flex-wrap items-center justify-center gap-3">
                        <GoogleLogo />
                        {embedded ? (
                            <span className="text-sm font-semibold text-foreground">Google reviews</span>
                        ) : (
                            <h2 className="text-2xl font-bold text-foreground md:text-3xl">Google reviews</h2>
                        )}
                        {data.rating !== null && (
                            <span className="rounded-full border border-border bg-muted px-3 py-1 text-sm font-semibold text-warning-ink">
                                {data.rating.toFixed(1)} ★
                            </span>
                        )}
                        <span className="text-sm font-medium text-muted-foreground">
                            {data.total.toLocaleString()} reviews
                        </span>
                    </div>
                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {data.reviews.map((review) => (
                            <ReviewCard key={`${review.name}-${review.when}`} review={review} />
                        ))}
                    </div>
                    <p className="mt-6 text-center text-xs text-muted-foreground">
                        Reviews shown in the order Google gives them.{' '}
                        {data.maps_url !== null && (
                            <a href={data.maps_url} target="_blank" rel="noopener noreferrer" className="underline">
                                See all on Google
                            </a>
                        )}
                    </p>
                </Wrapper>
            )}
        </div>
    );
}

function Wrapper({ embedded, children }: { embedded: boolean; children: React.ReactNode }) {
    if (embedded) return <div>{children}</div>;
    return (
        <section className="bg-muted/50 px-4 py-12 sm:px-6 lg:px-8">
            <div className="mx-auto max-w-7xl">{children}</div>
        </section>
    );
}
