import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, cleanup } from '@testing-library/react';

// A ticket the team had answered read "In Progress" to the person who asked,
// with a priority they never chose, and offered both Cancel and Close.
vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));

const get = vi.fn<(...args: unknown[]) => unknown>();
vi.mock('axios', () => ({ default: { get: (...args: unknown[]): unknown => get(...args), post: vi.fn() } }));

import PortalSupportPage from '@/web/pages/PortalSupportPage';
import type { User } from '@/types/user';

function ticket(status: string) {
    return {
        id: 7,
        subject: 'My invoice total',
        message: 'The invoice shows a different total.',
        status,
        priority: 'medium',
        created_at: '2026-09-26T14:53:00Z',
        updated_at: '2026-09-26T14:56:00Z',
        messages:
            status === 'in_progress'
                ? [
                      {
                          id: 1,
                          message: 'The quote was for one side of the house.',
                          is_from_support: true,
                          created_at: '2026-09-26T14:56:00Z',
                          user: { first_name: 'Dana', last_name: 'Reyes' },
                      },
                  ]
                : [],
    };
}

async function open(status: string) {
    get.mockImplementation((url) =>
        Promise.resolve({
            data: String(url).endsWith('/7')
                ? { success: true, ticket: ticket(status) }
                : { success: true, tickets: [ticket(status)] },
        }),
    );
    render(<PortalSupportPage user={{ id: 1 } as User} profileContext={null} />);
    fireEvent.click(await screen.findByRole('button', { name: /My invoice total/ }));
    await screen.findByText('Ticket details');
}

describe('a customer’s support tickets', () => {
    afterEach(() => {
        cleanup();
        get.mockReset();
    });

    it('calls a ticket the team answered answered, and offers to close it', async () => {
        await open('in_progress');

        expect((await screen.findAllByText('Answered')).length).toBeGreaterThan(1);
        expect(screen.queryByText('In Progress')).toBeNull();
        expect(screen.queryByText('medium')).toBeNull();
        expect(await screen.findByRole('button', { name: 'Close ticket' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Cancel ticket' })).toBeNull();
    });

    it('lets a question nobody answered yet be withdrawn', async () => {
        await open('open');

        expect(await screen.findByRole('button', { name: 'Cancel ticket' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Close ticket' })).toBeNull();
    });

    it('says in words why a closed ticket takes no reply', async () => {
        await open('cancelled');

        expect(
            await screen.findByText('You cancelled this ticket. For anything else, open a new ticket.'),
        ).toBeTruthy();
    });
});
