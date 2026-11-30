import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, waitFor, within } from '@testing-library/react';

vi.mock('sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }));

import { JobActions, type ActionableJob } from '@/web/components/shared/JobActions';
import ContractorProjectDetail from '@/web/pages/v2/ContractorProjectDetail';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));

const JOB: ActionableJob = {
    id: 7,
    status: 'in_progress',
    past_due: false,
    scheduled_at: '2026-09-25T13:30:00+00:00',
    customer: { name: 'Jane Porter', reachable: true, has_account: true },
    price: null,
    price_min: 299,
    price_max: 449,
};

function reply(appointment: Partial<ActionableJob>) {
    return vi
        .spyOn(globalThis, 'fetch')
        .mockResolvedValue(new Response(JSON.stringify({ appointment }), { status: 200 }));
}

const body = (fetchMock: ReturnType<typeof reply>): unknown => JSON.parse(fetchMock.mock.calls[0]?.[1]?.body as string);
const urlOf = (fetchMock: ReturnType<typeof reply>): string => fetchMock.mock.calls[0]?.[0] as string;

// A job with only an estimate was marked done with no price: it counted $0 of work done beside the "$299-$449" the Jobs
// list gave it.
describe('finishing a job with only an estimate', () => {
    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
    });

    it('asks what the pro charged, with the estimate as a guide, and sends it', async () => {
        const fetchMock = reply({ status: 'completed', price: 350, price_min: null, price_max: null });
        render(<JobActions job={JOB} onChange={() => undefined} />);

        fireEvent.click(screen.getByRole('button', { name: 'Mark as done' }));
        expect(screen.getByText('Estimated at $299–$449. Leave it empty if you don’t know it yet.')).toBeTruthy();
        fireEvent.change(screen.getByLabelText('What you charged, in dollars (optional)'), {
            target: { value: '350' },
        });
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Mark as done' }));

        await waitFor(() => {
            expect(fetchMock).toHaveBeenCalled();
        });
        expect(urlOf(fetchMock)).toBe('/portal/contractor/projects/7/status');
        expect(body(fetchMock)).toEqual({ status: 'completed', price: 350 });
    });

    it('can go without one', async () => {
        const fetchMock = reply({ status: 'completed' });
        render(<JobActions job={JOB} onChange={() => undefined} />);

        fireEvent.click(screen.getByRole('button', { name: 'Mark as done' }));
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Mark as done' }));

        await waitFor(() => {
            expect(fetchMock).toHaveBeenCalled();
        });
        expect(body(fetchMock)).toEqual({ status: 'completed' });
    });

    it('does not ask about a job with its price set', async () => {
        render(
            <JobActions job={{ ...JOB, price: 180, price_min: null, price_max: null }} onChange={() => undefined} />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Mark as done' }));

        expect(await screen.findByText('Jane Porter is told the job is finished and asked to rate it.')).toBeTruthy();
        expect(screen.queryByLabelText(/What you charged/)).toBeNull();
    });

    // The job page hid its actions on every finished job, so the button above was never on it.
});

// The same job once done: the price can still be added, on its page.
describe('a finished job with no price', () => {
    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
    });

    it('shows the job page of a finished job with no price where to add it', () => {
        document.body.innerHTML = '';
        const root = document.createElement('div');
        root.id = 'web-app';
        root.dataset['project'] = JSON.stringify({
            id: 4,
            title: 'Ceiling fan installation',
            status: 'completed',
            past_due: false,
            scheduled_at: '2026-09-14T19:00:00+00:00',
            price: null,
            price_min: 299,
            price_max: 449,
            address: '12 Pine St, Biloxi, MS 39531',
            details: null,
            customer: { name: 'Jane Porter', email: null, phone: null },
            awaiting_acceptance: false,
            rating: null,
            review: null,
            invoice_client_id: null,
            thread_id: null,
            histories: [],
        });
        document.body.appendChild(root);
        render(<ContractorProjectDetail user={null} profileContext={null} />, { container: root });

        expect(screen.getByText('This job has no price yet, so Work done doesn’t count it.')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Add what you charged' })).toBeTruthy();
    });

    it('lets a finished job with no price take it on its page, and not in a list row', async () => {
        const fetchMock = reply({ status: 'completed', price: 210 });
        const done = { ...JOB, status: 'completed', price_min: null, price_max: null };
        const { unmount } = render(<JobActions job={done} inline onChange={() => undefined} />);
        expect(screen.queryByRole('button', { name: 'Add what you charged' })).toBeNull();
        unmount();

        render(<JobActions job={done} onChange={() => undefined} />);
        fireEvent.click(screen.getByRole('button', { name: 'Add what you charged' }));
        // Typed as people write it, with the sign and a comma: a text field, so no arrows either.
        const field = screen.getByLabelText('What you charged, in dollars');
        expect(field.getAttribute('type')).toBe('text');
        fireEvent.change(field, { target: { value: '$1,210' } });
        fireEvent.click(screen.getByRole('button', { name: 'Save price' }));

        await waitFor(() => {
            expect(fetchMock).toHaveBeenCalled();
        });
        expect(urlOf(fetchMock)).toBe('/portal/contractor/projects/7/price');
        expect(body(fetchMock)).toEqual({ price: 1210 });
    });
});

// A job at 11:00 is to close at 2 PM, but the pro may just be running late: it can still move that day.
describe('a job whose hour has passed', () => {
    afterEach(cleanup);

    it('asks how it went, and can still move on its own day', () => {
        const job: ActionableJob = { ...JOB, status: 'scheduled', past_due: true, earlier_today: true };
        render(<JobActions job={job} onChange={() => undefined} />);
        expect(screen.getByRole('button', { name: 'It’s done' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'It didn’t happen' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Move to another time' })).toBeTruthy();
        // At 11:05 the pro may be five minutes late: the customer can still be told they are on the way.
        expect(screen.getByRole('button', { name: 'I’m on the way' })).toBeTruthy();

        // In the daily brief's list: done or not beside every other row, the rest as a line under its time.
        cleanup();
        render(<JobActions job={job} inline part="close" onChange={() => undefined} />);
        expect(screen.getAllByRole('button').map((button) => button.textContent)).toEqual([
            'It’s done',
            'It didn’t happen',
        ]);
        cleanup();
        render(<JobActions job={job} part="later" onChange={() => undefined} />);
        expect(screen.getAllByRole('button').map((button) => button.textContent)).toEqual([
            'I’m on the way',
            'Move to another time',
        ]);

        // From an earlier day, it is only done or not.
        cleanup();
        render(<JobActions job={{ ...job, earlier_today: false }} onChange={() => undefined} />);
        expect(screen.queryByRole('button', { name: 'Move to another time' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'I’m on the way' })).toBeNull();
        cleanup();
        const { container } = render(
            <JobActions job={{ ...job, earlier_today: false }} part="later" onChange={() => undefined} />,
        );
        expect(container.textContent).toBe('');
    });
});

// A request from earlier today nobody confirmed: cancelling it opened up "the time", already gone.
describe('cancelling a job whose time has gone', () => {
    afterEach(cleanup);

    it('does not open the time up again', async () => {
        const job: ActionableJob = {
            ...JOB,
            status: 'pending',
            past_due: false,
            earlier_today: true,
            scheduled_at: new Date(Date.now() - 2 * 3600_000).toISOString(),
        };
        render(<JobActions job={job} onChange={() => undefined} />);
        fireEvent.click(screen.getByRole('button', { name: 'Cancel job' }));
        expect(await screen.findByText('Jane Porter is told. This can’t be undone.')).toBeTruthy();
    });
});
