import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, waitFor, cleanup, within } from '@testing-library/react';

// The page offered "Send via Email" and "Text message", sent nothing, said "Invite sent", and reloaded before anyone
// could read it.
const toast = vi.hoisted(() => ({ success: vi.fn(), error: vi.fn() }));
vi.mock('sonner', () => ({ toast }));
vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({
        subtitle,
        actions,
        children,
    }: {
        subtitle: string;
        actions: React.ReactNode;
        children: React.ReactNode;
    }) => (
        <div>
            <p>{subtitle}</p>
            {actions}
            {children}
        </div>
    ),
}));

import ContractorInvites from '@/web/pages/v2/ContractorInvites';

const LINK = 'http://127.0.0.1/invite/QMV5BVIK';
const row = {
    id: 7,
    token: 't'.repeat(64),
    short_code: 'QMV5BVIK',
    invite_url: LINK,
    email: 'jane@example.test',
    first_name: 'Jane',
    status: 'pending',
    expires_at: '2026-10-24T00:00:00+00:00',
    consumed_at: null,
    created_at: '2026-09-24T00:00:00+00:00',
};

function mount(invites: object[] = []) {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['invites'] = JSON.stringify(invites);
    root.dataset['stats'] = JSON.stringify({ total: 0, pending: 0, accepted: 0, expired: 0 });
    document.body.appendChild(root);
    return render(<ContractorInvites user={null} profileContext={null} />, { container: root });
}

/** The invite endpoint answers with the new invite; the list endpoint with the one row. */
function server(created: Record<string, unknown>) {
    return (url: string): Promise<Response> =>
        Promise.resolve(
            url === '/portal/contractor/api/invites'
                ? new Response(JSON.stringify(created), { status: 201 })
                : new Response(
                      JSON.stringify({ invites: [row], stats: { total: 1, pending: 1, accepted: 0, expired: 0 } }),
                      { status: 200 },
                  ),
        );
}

describe('the contractor’s invites page', () => {
    afterEach(() => {
        cleanup();
        vi.useRealTimers();
        vi.unstubAllGlobals();
        toast.success.mockReset();
    });

    it('creates a link, copies it and lists it, without offering to send anything', async () => {
        const fetchMock = vi.fn(server({ id: 7, invite_url: LINK, status: 'pending' }));
        const writeText = vi.fn(() => Promise.resolve());
        vi.stubGlobal('fetch', fetchMock);
        vi.stubGlobal('navigator', { clipboard: { writeText } });
        mount();

        fireEvent.click(screen.getByRole('button', { name: 'Invite a customer' }));
        expect(screen.queryByText('Send via')).toBeNull();
        fireEvent.change(screen.getByLabelText('Customer name (optional)'), { target: { value: 'Jane' } });
        fireEvent.click(screen.getByRole('button', { name: 'Create link' }));

        await waitFor(() => {
            expect(toast.success).toHaveBeenCalledWith('Link copied. Send it to Jane by text or email.');
        });
        expect(writeText).toHaveBeenCalledWith(LINK);
        const [, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        expect((JSON.parse(init.body as string) as { channel_sent: string }).channel_sent).toBe('link');
        await waitFor(() => {
            expect(within(screen.getByRole('table')).getByText('Jane')).toBeTruthy();
        });
        // In the table, one under the name for phones and one in its column for wider screens;
        // the phone card keeps only the first. CSS shows one of the three.
        expect(within(screen.getByRole('table')).getAllByRole('button', { name: 'Copy link' })).toHaveLength(2);
        expect(screen.getAllByRole('button', { name: 'Copy link' })).toHaveLength(3);
        expect(screen.queryByTitle('Resend invite')).toBeNull();
    });

    // On a phone the date sat mid-row in its own column, and the code and
    // status scrolled off the screen.
    it('keeps a phone to the customer column, with the date in it', () => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-09-26T15:00:00Z'));
        mount([row]);

        for (const header of ['Created', 'Code', 'Status']) {
            expect(screen.getByRole('columnheader', { name: header }).className).toContain('hidden sm:table-cell');
        }
        expect(screen.getByRole('table').className).toContain('min-w-0');
        const customer = within(screen.getByRole('table')).getByText('Jane').closest('td');
        expect(customer?.className).not.toContain('hidden');
        expect(customer?.textContent).toContain('Created Sep 23');
        expect(customer?.textContent).not.toContain('2026');
    });

    it('says the link was created when the browser will not copy it', async () => {
        vi.stubGlobal('fetch', vi.fn(server({ id: 7, invite_url: LINK })));
        vi.stubGlobal('navigator', {
            clipboard: {
                writeText: vi.fn(() => Promise.reject(new Error('denied'))),
            },
        });
        mount();

        fireEvent.click(screen.getByRole('button', { name: 'Invite a customer' }));
        fireEvent.click(screen.getByRole('button', { name: 'Create link' }));

        await waitFor(() => {
            expect(toast.success).toHaveBeenCalledWith(
                'Link created. Copy it from the list and send it to your customer.',
            );
        });
    });
});
