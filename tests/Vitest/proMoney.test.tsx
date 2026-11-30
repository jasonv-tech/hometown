import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children, subtitle }: { children: React.ReactNode; subtitle?: React.ReactNode }) => (
        <div>
            <p>{subtitle}</p>
            {children}
        </div>
    ),
}));
// The chart draws on a canvas; what is under test is the numbers and the list.
vi.mock('@/components/ui/ChartCard', () => ({
    ChartCard: ({ title, subtitle }: { title: string; subtitle?: string }) => (
        <section aria-label={title}>{subtitle}</section>
    ),
}));

import ContractorEarningsV2 from '@/web/pages/v2/ContractorEarnings';
import ContractorEndOfDay from '@/web/pages/v2/ContractorEndOfDay';

function mount(Page: React.ComponentType<{ user: never; profileContext: never }>, data: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    for (const [key, value] of Object.entries(data)) root.dataset[key] = JSON.stringify(value);
    document.body.appendChild(root);
    return render(<Page user={null as never} profileContext={null as never} />, { container: root });
}

// Earnings averaged $348 over five jobs where Home said $435 over the four with a price, and listed
// the job with no price as "$0". End of day said "Earned today $0" for a job done with no price.
describe('a job finished with no price yet', () => {
    afterEach(cleanup);

    it('is counted as done on Earnings, not as $0 of work', () => {
        mount(ContractorEarningsV2, {
            period: '30d',
            series: [{ date: '2026-09-27', earned: 1740 }],
            byService: [
                { title: 'Privacy fence replacement', revenue: 1740, jobs: 4, unpriced: 0 },
                { title: 'Fence repair, 20 feet', revenue: 0, jobs: 1, unpriced: 1 },
            ],
            totals: { earned: 1740, jobsCompleted: 5, avgPerJob: 435, unpricedJobs: 1 },
        });

        expect(screen.getByText('$435')).toBeTruthy();
        expect(screen.getByText('1 finished job has no price yet')).toBeTruthy();
        const row = screen.getByText('Fence repair, 20 feet').closest('li');
        expect(row?.textContent).toContain('No price yet');
        expect(row?.textContent).not.toContain('$0');
        expect(
            screen.getByText('The jobs you finished, at what you charged. The money you took in is under Payments.'),
        ).toBeTruthy();
    });

    it('says so on End of day, and counts the jobs done alone', () => {
        mount(ContractorEndOfDay, {
            summary: { date: 'Monday, September 28', closed: 2, earned: 180, unpriced: 1, tomorrow: 1 },
            closedJobs: [
                { id: 4, title: 'Gate repair', client: 'Jane Porter', price: 180 },
                { id: 5, title: 'Fence repair', client: 'Tom Reed', price: null },
            ],
            tomorrowJobs: [],
        });

        expect(screen.getByText('Jobs done today')).toBeTruthy();
        expect(screen.queryByText(/ of /)).toBeNull();
        expect(screen.getByText('1 job has no price yet')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'No price yet' }).getAttribute('href')).toBe(
            '/portal/contractor/projects/5',
        );
    });
});
