import data from './reviewsData.json';

interface StoredReview {
    id: number;
    name: string;
    rating: number;
    text: string;
    profilePhotoUrl: string | null;
    reviewUrl?: string;
    postedAt?: string;
    date?: string;
}

interface StoredQuote {
    name: string;
    quote: string;
    postedAt?: string;
}

export interface Review {
    id: number;
    name: string;
    rating: number;
    text: string;
    date: string;
    profilePhotoUrl: string | null;
    reviewUrl: string;
    postedAt?: Date;
}

export interface FeaturedReview {
    name: string;
    quote: string;
    date: string;
    rating: number;
    profilePhotoUrl: string | null;
    reviewUrl: string;
    postedAt?: Date;
}

const DAY_MS = 1000 * 60 * 60 * 24;

export const GOOGLE_REVIEWS_URL: string = data.url;

export const REVIEW_SUMMARY: { rating: number; total: number } = data.summary;

function plural(count: number, one: string, unit: string): string {
    return count === 1 ? one : `${String(count)} ${unit}s ago`;
}

function timeAgo(date: Date): string {
    const days = Math.floor((Date.now() - date.getTime()) / DAY_MS);
    if (days < 1) return 'today';
    if (days === 1) return 'yesterday';
    if (days < 30) return `${String(days)} days ago`;

    const months = Math.floor(days / 30);
    if (months < 12) return plural(months, 'a month ago', 'month');

    return plural(Math.floor(months / 12), 'a year ago', 'year');
}

function toReview(stored: StoredReview): Review {
    const postedAt = stored.postedAt === undefined ? undefined : new Date(stored.postedAt);
    const review: Review = {
        id: stored.id,
        name: stored.name,
        rating: stored.rating,
        text: stored.text,
        date: postedAt ? timeAgo(postedAt) : (stored.date ?? ''),
        profilePhotoUrl: stored.profilePhotoUrl,
        reviewUrl: stored.reviewUrl ?? GOOGLE_REVIEWS_URL,
    };

    return postedAt ? { ...review, postedAt } : review;
}

export const REVIEWS: readonly Review[] = (data.reviews as StoredReview[]).map(toReview);

/** What a quote takes from the full review by the same person, or the defaults when there is none. */
function fromFullReview(
    full: Review | undefined,
): Pick<FeaturedReview, 'date' | 'rating' | 'profilePhotoUrl' | 'reviewUrl'> {
    if (!full) return { date: 'a year ago', rating: 5, profilePhotoUrl: null, reviewUrl: GOOGLE_REVIEWS_URL };

    return { date: full.date, rating: full.rating, profilePhotoUrl: full.profilePhotoUrl, reviewUrl: full.reviewUrl };
}

function toFeatured(stored: StoredQuote): FeaturedReview {
    const inherited = fromFullReview(REVIEWS.find((review) => review.name === stored.name));
    if (stored.postedAt === undefined) return { ...inherited, name: stored.name, quote: stored.quote };

    const postedAt = new Date(stored.postedAt);

    return { ...inherited, name: stored.name, quote: stored.quote, date: timeAgo(postedAt), postedAt };
}

export const FEATURED_REVIEWS: readonly FeaturedReview[] = (data.featured as StoredQuote[]).map(toFeatured);
