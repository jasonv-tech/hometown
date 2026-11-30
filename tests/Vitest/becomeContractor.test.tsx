import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, waitFor, cleanup } from '@testing-library/react';

// The server asked for a business name this page never sent: every client who
// pressed the button read "Something went wrong".
vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));

import BecomeContractorPage from '@/web/pages/BecomeContractorPage';

function mount() {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
    return render(<BecomeContractorPage user={null} profileContext={null} />);
}

describe('becoming a pro', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('sends the business name the server needs', async () => {
        const fetchMock = vi.fn(() =>
            Promise.resolve(
                new Response(JSON.stringify({ success: true, redirect: '/portal/contractor/onboarding' }), {
                    status: 200,
                }),
            ),
        );
        vi.stubGlobal('fetch', fetchMock);
        mount();

        const start = screen.getByRole('button', { name: 'Start setup' });
        expect((start as HTMLButtonElement).disabled).toBe(true);
        fireEvent.change(screen.getByLabelText('Business name'), { target: { value: '  Lopez Tile & Grout ' } });
        fireEvent.click(start);

        await waitFor(() => {
            expect(fetchMock).toHaveBeenCalledTimes(1);
        });
        const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        expect(url).toBe('/portal/become-contractor/start');
        expect(JSON.parse(init.body as string)).toEqual({ business_name: 'Lopez Tile & Grout' });
    });

    it('shows the reason the server gives', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(() =>
                Promise.resolve(
                    new Response(
                        JSON.stringify({
                            message: 'x',
                            errors: { business_name: ['The business name needs at least 2 characters.'] },
                        }),
                        { status: 422 },
                    ),
                ),
            ),
        );
        mount();

        fireEvent.change(screen.getByLabelText('Business name'), { target: { value: 'AB' } });
        fireEvent.click(screen.getByRole('button', { name: 'Start setup' }));

        expect(await screen.findByText('The business name needs at least 2 characters.')).toBeTruthy();
    });

    // A 500 comes back as an HTML page; read as JSON it would blame the connection.
    it('does not blame the connection for a server error', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response('<!doctype html><title>Server Error</title>', { status: 500 }))),
        );
        mount();

        fireEvent.change(screen.getByLabelText('Business name'), { target: { value: 'Lopez Tile & Grout' } });
        fireEvent.click(screen.getByRole('button', { name: 'Start setup' }));

        expect(await screen.findByText('We couldn’t start your setup. Try again.')).toBeTruthy();
        expect(screen.queryByText(/could not reach/)).toBeNull();
    });
});
