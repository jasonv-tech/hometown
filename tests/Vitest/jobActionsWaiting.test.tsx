import { describe, it, expect, afterEach, afterAll, beforeAll, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, waitFor, within } from '@testing-library/react';

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }));

import { JobActions, type ActionableJob } from '@/web/components/shared/JobActions';

const REQUEST: ActionableJob = {
    id: 9,
    status: 'pending',
    past_due: false,
    scheduled_at: null,
    customer: { name: 'Jane Porter', reachable: true, has_account: true },
};

// A request booked in one tap from the app has no time and waits for the pro. The page
// offered only "Move to another time" and "Cancel job", and moving it left it waiting.
describe('a request still waiting for the pro', () => {
    // The fixtures' dates are fixed, so the clock is too: "ahead" must not depend on the day the suite runs.
    beforeAll(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-09-27T15:00:00Z'));
    });
    afterAll(() => vi.useRealTimers());
    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
    });

    it('is given a time, and the time confirms it', async () => {
        const fetchMock = vi
            .spyOn(globalThis, 'fetch')
            .mockResolvedValue(
                new Response(
                    JSON.stringify({ appointment: { status: 'scheduled', scheduled_at: '2026-09-29T15:00:00+00:00' } }),
                    { status: 200 },
                ),
            );
        const onChange = vi.fn();
        render(<JobActions job={REQUEST} onChange={onChange} />);

        fireEvent.click(screen.getByRole('button', { name: 'Set a time' }));
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText('Set a time for this job')).toBeTruthy();
        expect(within(dialog).getByText(/Saving the time confirms the job\. Jane Porter is told\./)).toBeTruthy();
        fireEvent.change(within(dialog).getByLabelText('Date and time'), { target: { value: '2026-09-29T10:00' } });
        fireEvent.click(within(dialog).getByRole('button', { name: 'Confirm the time' }));

        await waitFor(() => {
            expect(onChange).toHaveBeenCalled();
        });
        expect(fetchMock.mock.calls[0]?.[0]).toBe('/portal/contractor/projects/9/reschedule');
        expect(onChange).toHaveBeenCalledWith(expect.objectContaining({ status: 'scheduled' }));
    });

    it('with a time already, is confirmed at it', () => {
        render(
            <JobActions job={{ ...REQUEST, scheduled_at: '2026-09-30T15:00:00+00:00' }} onChange={() => undefined} />,
        );

        expect(screen.getByRole('button', { name: 'Confirm the time' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Move to another time' })).toBeNull();
    });
});

// A job with nobody on file promised "The customer is told the job is finished and asked to rate it."
describe('a job with no customer on file', () => {
    afterEach(cleanup);

    it('promises nobody a message', async () => {
        render(
            <JobActions
                job={{
                    id: 3,
                    status: 'in_progress',
                    past_due: false,
                    scheduled_at: '2026-09-28T15:00:00+00:00',
                    customer: null,
                    price: 180,
                }}
                onChange={() => undefined}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Mark as done' }));

        expect(await screen.findByText('It moves to your completed jobs.')).toBeTruthy();
    });

    it('names "the customer" in the middle of a sentence, not "The customer"', async () => {
        render(
            <JobActions
                job={{
                    id: 4,
                    status: 'scheduled',
                    past_due: true,
                    scheduled_at: '2026-09-21T15:00:00+00:00',
                    customer: { name: '', reachable: true, has_account: false },
                }}
                onChange={() => undefined}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'It didn’t happen' }));

        expect(
            await screen.findByText('It comes off your schedule and the customer is told. This can’t be undone.'),
        ).toBeTruthy();
    });
});
