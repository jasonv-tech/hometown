import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen, fireEvent, waitFor, cleanup } from '@testing-library/react';

// The page posted its approval to /hub/quote//approve with fields the server did not read, and nothing checked what it
// sends. The signature pad draws on a canvas, which jsdom lacks; here it signs on click.
vi.mock('@/components/ui/SignaturePad', () => ({
    SignaturePad: ({ onChange, error }: { onChange: (image: string) => void; error?: string | null }) => (
        <div>
            <button
                type="button"
                onClick={() => {
                    onChange('data:image/png;base64,SIGNED');
                }}
            >
                Sign here
            </button>
            {error && <p>{error}</p>}
        </div>
    ),
}));

import PublicQuote from '@/web/pages/public/PublicQuote';

const TOKEN = 'tok_abc123';

const quote = {
    token: TOKEN,
    number: 'Q-2026-0007',
    state: 'open',
    preview: false,
    issued_at: '2026-09-22T15:00:00+00:00',
    valid_until: '2026-10-14',
    days_left: 20,
    approved_at: null,
    declined_at: null,
    currency: 'USD',
    subtotal_cents: 425000,
    discount_cents: 0,
    tax_cents: 31350,
    tax_rate: 0.0825,
    taxable_cents: 425000,
    total_cents: 456350,
    deposit_cents: 50000,
    terms: 'Payment due upon completion.',
    company: {
        name: 'Whitfield Fence',
        logo_url: null,
        brand_color: null,
        phone: '(601) 555-0142',
        email: null,
        website: null,
    },
    customer: { name: 'Maria Lopez', email: 'maria@example.test' },
    items: [
        {
            id: 1,
            description: '6 ft cedar privacy fence',
            quantity: 96,
            unit_price_cents: 3250,
            line_total_cents: 312000,
        },
    ],
    signature: null,
};

const approved = {
    ...quote,
    state: 'approved',
    approved_at: '2026-09-24T18:00:00+00:00',
    signature: { name: 'Maria Lopez', signed_at: '2026-09-24T18:00:00+00:00', image: null },
};

function mount(data: Record<string, unknown> = quote) {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['quote'] = JSON.stringify(data);
    document.body.appendChild(root);
    return render(<PublicQuote />, { container: root });
}

function respond(status: number, body: unknown) {
    const fetchMock = vi.fn(() =>
        Promise.resolve(
            new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }),
        ),
    );
    vi.stubGlobal('fetch', fetchMock);
    return fetchMock;
}

function signAndApprove() {
    fireEvent.click(screen.getByRole('button', { name: 'Sign here' }));
    fireEvent.click(screen.getByRole('button', { name: 'Approve and sign' }));
}

describe('the public quote page', () => {
    beforeEach(() => {
        window.scrollTo = vi.fn();
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('shows the tax rate, the deposit and the last day to approve', () => {
        mount();

        expect(screen.getByText('Tax (8.25%)')).toBeTruthy();
        expect(screen.getByText('Balance after deposit')).toBeTruthy();
        expect(screen.getByText('Approve by October 14, 2026.')).toBeTruthy();
        expect(
            screen.getByText(
                'Sign below to approve this quote for $4,563.50. This page does not take payment; you pay the $500.00 deposit directly to Whitfield Fence.',
            ),
        ).toBeTruthy();
    });

    it('names the base of the tax when only some lines are taxable', () => {
        // 8.25% of the $4,250 subtotal would be $350.63; the $313.50 is on the $3,800 of taxable lines.
        mount({ ...quote, taxable_cents: 380000 });

        expect(screen.getByText('Tax (8.25% of $3,800.00)')).toBeTruthy();
    });

    it('says how to reach a pro who listed no phone or email', () => {
        mount({ ...quote, state: 'expired', company: { ...quote.company, phone: null, email: null, website: null } });

        expect(screen.getAllByText('Whitfield Fence will contact you about this quote.').length).toBeGreaterThan(0);
    });

    it('asks for a signature before sending anything, and clears the error once the customer signs', () => {
        const fetchMock = respond(200, {});
        mount();

        fireEvent.click(screen.getByRole('button', { name: 'Approve and sign' }));
        expect(screen.getByText('Add your signature before you approve.')).toBeTruthy();
        expect(fetchMock).not.toHaveBeenCalled();

        fireEvent.click(screen.getByRole('button', { name: 'Sign here' }));
        expect(screen.queryByText('Add your signature before you approve.')).toBeNull();
    });
});

describe('the public quote page, answered', () => {
    beforeEach(() => {
        window.scrollTo = vi.fn();
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('approves at /q with the name and the signature, then shows it approved', async () => {
        const fetchMock = respond(200, { quote: approved });
        mount();

        signAndApprove();

        await waitFor(() => {
            expect(screen.getByText('Approved on September 24, 2026')).toBeTruthy();
        });
        const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        expect(url).toBe(`/q/${TOKEN}/approve`);
        expect(JSON.parse(init.body as string)).toEqual({
            signed_by_name: 'Maria Lopez',
            signature_image: 'data:image/png;base64,SIGNED',
        });
        expect((init.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('csrf-1');
        expect(
            screen.getByText(/Next step: contact Whitfield Fence to schedule the work and pay the \$500\.00 deposit\./),
        ).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Approve and sign' })).toBeNull();
    });

    it('declines at /q with the reason', async () => {
        const fetchMock = respond(200, {
            quote: { ...quote, state: 'declined', declined_at: '2026-09-24T18:00:00+00:00' },
        });
        mount();

        fireEvent.click(screen.getByRole('button', { name: 'Decline this quote' }));
        fireEvent.change(screen.getByLabelText(/Reason for declining/), {
            target: { value: 'Went with someone closer' },
        });
        fireEvent.click(screen.getByRole('button', { name: 'Decline quote' }));

        await waitFor(() => {
            expect(screen.getByText('You declined this quote on September 24, 2026')).toBeTruthy();
        });
        const [url, init] = fetchMock.mock.calls[0] as unknown as [string, RequestInit];
        expect(url).toBe(`/q/${TOKEN}/decline`);
        expect(JSON.parse(init.body as string)).toEqual({ reason: 'Went with someone closer' });
    });

    it('shows what another tab answered instead of an error', async () => {
        respond(422, { message: 'This quote was already approved.', quote: approved });
        mount();

        signAndApprove();

        await waitFor(() => {
            expect(screen.getByText('Approved on September 24, 2026')).toBeTruthy();
        });
    });
});

describe('the public quote page, refused', () => {
    beforeEach(() => {
        window.scrollTo = vi.fn();
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('shows the server’s reason when it refuses and the quote is still open', async () => {
        respond(422, { message: 'Enter your full name.', quote });
        mount();

        signAndApprove();

        await waitFor(() => {
            expect(screen.getByRole('alert').textContent).toBe('Enter your full name.');
        });
    });

    it('never shows the customer "Server Error"', async () => {
        respond(500, { message: 'Server Error' });
        mount();

        signAndApprove();

        await waitFor(() => {
            expect(screen.getByRole('alert').textContent).toBe(
                'Your response didn’t go through. Try again in a few minutes.',
            );
        });
    });

    it('shows the pro what the customer signs, with nothing to press', () => {
        mount({ ...quote, preview: true });

        expect(screen.getByText('Preview of your quote')).toBeTruthy();
        expect(screen.getByText('Waiting for Maria')).toBeTruthy();
        expect(screen.getByText('Only your customer can approve or decline.')).toBeTruthy();
        expect(
            screen.getByRole<HTMLButtonElement>('button', { name: 'Approve and sign' }).closest('fieldset')?.disabled,
        ).toBe(true);
        expect(screen.queryByRole('button', { name: 'Decline this quote' })).toBeNull();
    });
});
