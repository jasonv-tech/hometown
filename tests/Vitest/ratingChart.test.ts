import { describe, it, expect } from 'vitest';
import { daysBetween, ratingChartOption } from '@/lib/ratingChart';

const COLORS = { primary: '#000', foreground: '#111', muted: '#222', border: '#333', card: '#fff', series: [] };

// Reviews drew its trend as a smoothed line over only the days with reviews, from 0 to 5, dated
// "09-26", in light colors on the dark theme; Reports had moved to points on every day.
describe('the rating chart', () => {
    it('has every day of the span, empty ones in their place', () => {
        expect(daysBetween('2026-09-26', '2026-09-28')).toEqual(['2026-09-26', '2026-09-27', '2026-09-28']);
    });

    it('draws each day as a point from one star to five', () => {
        const option = ratingChartOption(
            ['2026-09-26', '2026-09-27', '2026-09-28'],
            [
                { date: '2026-09-26', avg: 4 },
                { date: '2026-09-28', avg: 5 },
            ],
            COLORS,
            {},
        );
        const series = (option.series as { type: string; data: (number | null)[] }[])[0];

        expect(series?.type).toBe('scatter');
        expect(series?.data).toEqual([4, null, 5]);
        expect((option.yAxis as { min: number }).min).toBe(1);
        expect((option.xAxis as { data: string[] }).data[0]).toBe('Sep 26');
    });
});
