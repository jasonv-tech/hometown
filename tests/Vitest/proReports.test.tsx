import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
// The charts draw on a canvas; what is under test is the list beside them.
vi.mock('@/components/ui/ChartCard', () => ({
    ChartCard: ({ title }: { title: string }) => <section aria-label={title} />,
}));

import ContractorAnalyticsV2 from '@/web/pages/v2/ContractorAnalytics';

function mount(data: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    for (const [key, value] of Object.entries(data)) root.dataset[key] = JSON.stringify(value);
    document.body.appendChild(root);
    return render(<ContractorAnalyticsV2 user={null} profileContext={null} />, { container: root });
}

// Service breakdown listed $350, $780, $350, $260, "No price yet", beside a ring of jobs that said
// nothing more, whose legend ran over it on a phone. The list is in order now, each with a bar measured
// against the top service.
describe('the pro’s reports', () => {
    afterEach(cleanup);

    it('lists the services by the work done, the unpriced last, each with a bar against the top one', () => {
        mount({
            revenueSeries: [{ date: '2026-09-27', total: 1130, jobs: 3, unpriced: 1 }],
            jobsByStatus: { completed: 3 },
            topServices: [
                { title: 'Gate repair', count: 1, revenue: 350 },
                { title: 'Fence repair, 20 feet', count: 1, revenue: 0 },
                { title: 'Privacy fence replacement', count: 1, revenue: 780 },
            ],
        });

        const rows = screen.getAllByRole('listitem');
        expect(rows.map((row) => row.querySelector('p')?.textContent)).toEqual([
            'Privacy fence replacement',
            'Gate repair',
            'Fence repair, 20 feet',
        ]);
        expect(rows[2]?.textContent).toContain('No price yet');
        // $780 is the whole bar, $350 under half of it, and a job with no price has none.
        const bars = Array.from(document.querySelectorAll<HTMLElement>('li [aria-hidden] > div')).map(
            (bar) => bar.style.width,
        );
        expect(bars).toEqual(['100%', '45%']);
        expect(screen.queryByLabelText('Top services')).toBeNull();
    });

    // Five services under "Work done per service" read as all of it, with half the work left out.
    it('adds the rest as one row, so the list adds up to the work done', () => {
        mount({
            revenueSeries: [{ date: '2026-09-27', total: 2000, jobs: 6, unpriced: 0 }],
            jobsByStatus: { completed: 6 },
            topServices: [
                { title: 'Gate repair', count: 1, revenue: 350 },
                { title: 'Privacy fence replacement', count: 2, revenue: 780 },
            ],
        });

        const other = screen.getAllByRole('listitem').at(-1);
        expect(other?.textContent).toBe('Other services$8703 jobs');
    });
});
