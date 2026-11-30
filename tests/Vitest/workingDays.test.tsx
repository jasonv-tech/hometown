import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, waitFor } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }));

import ContractorCalendarV2 from '@/web/pages/v2/ContractorCalendar';

function mount(workDays: number[]) {
    document.body.innerHTML = '';
    window.history.pushState({}, '', '/portal/contractor/calendar?availability=1');
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['availability'] = JSON.stringify({
        global: { work_days: workDays, slots: [{ start: '08:00', end: '17:00' }] },
        dates: [],
    });
    root.dataset['jobs'] = JSON.stringify([]);
    document.body.appendChild(root);
    return render(<ContractorCalendarV2 user={null} profileContext={null} />, { container: root });
}

// The page counted days as Date.getDay() does, Sunday 0, and saved them that way;
// Homie and the app count Sunday as 7, so a Sunday set on the web was never booked.
describe('the pro’s working days', () => {
    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
    });

    it('reads Sunday as Homie keeps it, and saves it the same way', async () => {
        const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response('{}', { status: 200 }));
        mount([1, 2, 3, 4, 5, 7]);

        expect(screen.getByRole('button', { name: 'Sun' }).getAttribute('aria-pressed')).toBe('true');
        expect(screen.getByRole('button', { name: 'Sat' }).getAttribute('aria-pressed')).toBe('false');

        const saved = () => fetchMock.mock.calls.find(([url]) => (url as string).includes('/calendar/global'));
        fireEvent.click(screen.getByRole('button', { name: 'Save availability' }));
        await waitFor(() => {
            expect(saved()).toBeDefined();
        });
        const body = JSON.parse(saved()?.[1]?.body as string) as { work_days: number[] };
        expect(body.work_days).toEqual([1, 2, 3, 4, 5, 7]);
    });
});
