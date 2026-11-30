import React from 'react';
import { describe, it, expect, vi, afterEach, beforeEach } from 'vitest';
import { render, screen, fireEvent, cleanup, act, waitFor } from '@testing-library/react';

// An invoice issued from a job opens, says it was made, and its Back goes to the job it was made from, rather than
// the list of all invoices.
vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({
        children,
        actions,
        breadcrumbs,
    }: {
        children: React.ReactNode;
        actions?: React.ReactNode;
        breadcrumbs?: { label: string; href?: string }[];
    }) => (
        <div>
            <nav>
                {breadcrumbs?.map((b) => (
                    <span key={b.label}>{b.label}</span>
                ))}
            </nav>
            {actions}
            {children}
        </div>
    ),
}));

const toastSuccess = vi.fn();
vi.mock('sonner', () => ({
    toast: {
        success: (m: string) => {
            toastSuccess(m);
        },
        error: vi.fn(),
    },
}));

let props: Record<string, unknown> = {};
vi.mock('@/hooks/usePageProps', () => ({
    usePageProps: (key: string, fallback: unknown): unknown => (key in props ? props[key] : fallback),
    usePageFlag: () => false,
}));

import ContractorInvoiceDetailV2 from '@/web/pages/v2/ContractorInvoiceDetail';
import ContractorInvoicesV2 from '@/web/pages/v2/ContractorInvoices';

const invoice = {
    id: 9,
    number: 'INV-2026-0009',
    status: 'issued',
    issued_at: '2026-10-09T15:00:00Z',
    due_at: '2026-10-23T15:00:00Z',
    paid_at: null,
    subtotal: 180,
    total: 180,
    items: [{ id: 1, description: 'Gate repair', quantity: 1, unit_price: 180, amount: 180 }],
    client: { first_name: 'Kyle', last_name: 'B', email: 'kyle@example.com' },
};

function at(url: string) {
    window.history.replaceState({}, '', url);
}

describe('an invoice just made', () => {
    beforeEach(() => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        props = { invoice };
    });
    afterEach(() => {
        cleanup();
        toastSuccess.mockReset();
        vi.useRealTimers();
    });

    it('says it was emailed, once, and its Back goes to the job', () => {
        at('/portal/contractor/invoices/9?created=1&emailed=1&job=145');
        render(<ContractorInvoiceDetailV2 user={{ id: 1 } as never} profileContext={null} />);
        act(() => {
            vi.advanceTimersByTime(200);
        });

        expect(toastSuccess).toHaveBeenCalledTimes(1);
        expect(toastSuccess).toHaveBeenCalledWith('Invoice INV-2026-0009 emailed to kyle@example.com.');
        // A reload does not say it again; the job stays for Back.
        expect(window.location.search).toBe('?job=145');
        expect(screen.getByRole('link', { name: /Back/ }).getAttribute('href')).toBe('/portal/contractor/projects/145');
        expect(screen.getByText('Jobs')).toBeTruthy();
    });

    it('opened any other way, says nothing and goes back to the invoices', () => {
        at('/portal/contractor/invoices/9');
        render(<ContractorInvoiceDetailV2 user={{ id: 1 } as never} profileContext={null} />);
        act(() => {
            vi.advanceTimersByTime(200);
        });

        expect(toastSuccess).not.toHaveBeenCalled();
        expect(screen.getByRole('link', { name: /Back/ }).getAttribute('href')).toBe('/portal/contractor/invoices');
    });

    it('takes only a job number for Back', () => {
        at('/portal/contractor/invoices/9?job=javascript:alert(1)');
        render(<ContractorInvoiceDetailV2 user={{ id: 1 } as never} profileContext={null} />);

        expect(screen.getByRole('link', { name: /Back/ }).getAttribute('href')).toBe('/portal/contractor/invoices');
    });
});

describe('issuing an invoice from a job', () => {
    const assigned: string[] = [];
    const realLocation = window.location;

    beforeEach(() => {
        props = { invoices: [], clients: [{ id: 702, name: 'Off-platform Client', email: 'off@hometown.local' }] };
        assigned.length = 0;
        at('/portal/contractor/invoices?new=1&appointment=145&client_id=702');
        global.fetch = vi.fn(() =>
            Promise.resolve({
                ok: true,
                json: () => Promise.resolve({ success: true, emailed_to: null, invoice: { ...invoice, id: 12 } }),
            }),
        ) as never;
    });
    afterEach(() => {
        cleanup();
        Object.defineProperty(window, 'location', { configurable: true, value: realLocation });
    });

    it('opens the new invoice, with the job to go back to', async () => {
        render(<ContractorInvoicesV2 user={{ id: 1 } as never} profileContext={null} />);
        const { href, origin, pathname, search, hash } = window.location;
        const location = { href, origin, pathname, search, hash };
        Object.defineProperty(window, 'location', {
            configurable: true,
            value: new Proxy(location, {
                set(target, key, value) {
                    if (key === 'href') assigned.push(String(value));
                    (target as Record<string, unknown>)[key as string] = value;
                    return true;
                },
            }),
        });

        fireEvent.change(await screen.findByPlaceholderText('Description'), { target: { value: 'Gate repair' } });
        fireEvent.change(screen.getByPlaceholderText('Unit price'), { target: { value: '180' } });
        fireEvent.click(screen.getByRole('button', { name: 'Issue invoice' }));

        await waitFor(() => {
            expect(assigned).toEqual(['/portal/contractor/invoices/12?created=1&job=145']);
        });
    });

    it("never puts the customer's email in the address bar", async () => {
        global.fetch = vi.fn(() =>
            Promise.resolve({
                ok: true,
                json: () =>
                    Promise.resolve({
                        success: true,
                        emailed_to: 'off@hometown.local',
                        invoice: { ...invoice, id: 12 },
                    }),
            }),
        ) as never;
        render(<ContractorInvoicesV2 user={{ id: 1 } as never} profileContext={null} />);
        const { href, origin, pathname, search, hash } = window.location;
        const location = { href, origin, pathname, search, hash };
        Object.defineProperty(window, 'location', {
            configurable: true,
            value: new Proxy(location, {
                set(target, key, value) {
                    if (key === 'href') assigned.push(String(value));
                    (target as Record<string, unknown>)[key as string] = value;
                    return true;
                },
            }),
        });

        fireEvent.change(await screen.findByPlaceholderText('Description'), { target: { value: 'Gate repair' } });
        fireEvent.change(screen.getByPlaceholderText('Unit price'), { target: { value: '180' } });
        fireEvent.click(screen.getByRole('button', { name: 'Issue invoice' }));

        await waitFor(() => {
            expect(assigned).toEqual(['/portal/contractor/invoices/12?created=1&emailed=1&job=145']);
        });
    });
});
