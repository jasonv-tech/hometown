import { afterAll, beforeAll, describe, expect, it, vi } from 'vitest';
import expected from './fixtures/reviews-on-2026-10-09.json';

describe('the Google reviews shown on the site', () => {
    beforeAll(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-10-09T12:00:00Z'));
    });
    afterAll(() => vi.useRealTimers());

    it('show the same reviews, quotes and dates as before they moved to data', async () => {
        const reviews = await import('@/data/reviewsData');
        const shown = JSON.parse(
            JSON.stringify({
                url: reviews.GOOGLE_REVIEWS_URL,
                summary: reviews.REVIEW_SUMMARY,
                reviews: reviews.REVIEWS,
                featured: reviews.FEATURED_REVIEWS,
            }),
        ) as unknown;

        expect(shown).toEqual(expected);
    });

    it('count a dated review from the day it was posted', async () => {
        const { REVIEWS } = await import('@/data/reviewsData');

        expect(REVIEWS.find((review) => review.name === 'Sam G')?.date).toBe('6 months ago');
    });
});
