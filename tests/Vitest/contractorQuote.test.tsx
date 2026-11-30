import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

// Send, Convert to invoice and Void posted to routes that do not exist: "Send" promised the customer an email and
// answered "Could not send quote" every time.
vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({
        subtitle,
        actions,
        children,
    }: {
        subtitle?: string;
        actions?: React.ReactNode;
        children: React.ReactNode;
    }) => (
        <div>
            <p>{subtitle}</p>
            {actions}
            {children}
        </div>
    ),
}));

import ContractorQuoteDetail from '@/web/pages/v2/ContractorQuoteDetail';

function mount(
    status: string,
    customer: Record<string, unknown> | null = {
        id: 1,
        first_name: 'Maria',
        last_name: 'Lopez',
        email: 'maria@example.test',
    },
) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['quote'] = JSON.stringify({
        id: 3,
        number: 'Q-2026-0007',
        status,
        currency: 'USD',
        subtotal_cents: 425000,
        discount_cents: 0,
        tax_cents: 0,
        total_cents: 425000,
        deposit_cents: 0,
        tax_rate: 0,
        valid_until: null,
        terms: null,
        internal_notes: null,
        sent_at: null,
        first_viewed_at: null,
        approved_at: null,
        declined_at: null,
        converted_at: null,
        expired_at: null,
        approval_token: 't'.repeat(64),
        created_at: '2026-09-24T15:00:00+00:00',
        customer,
        items: [],
        invoice: null,
        activities: [],
    });
    document.body.appendChild(root);
    return render(<ContractorQuoteDetail user={null} profileContext={null} />, { container: root });
}

describe('a quote in the contractor portal', () => {
    afterEach(cleanup);

    it('offers no action that cannot work, and says why a draft stays a draft', () => {
        mount('draft');

        expect(screen.queryByRole('button', { name: /Send/ })).toBeNull();
        expect(screen.queryByRole('button', { name: /Void/ })).toBeNull();
        expect(screen.getByText('For Maria Lopez')).toBeTruthy();
        expect(
            screen.getByText('This quote is a draft, so your customer can’t see it. The portal can’t send quotes yet.'),
        ).toBeTruthy();
        expect(screen.queryByText('Deposit required')).toBeNull();
    });

    // A customer without a name left "For " under the title.
    // A customer who left only an email is still a customer: named by it, not "No customer".
    it('names a customer without a name by their email', () => {
        mount('draft', { id: 1, first_name: null, last_name: null, email: 'maria@example.test' });

        expect(screen.getByText('For maria@example.test')).toBeTruthy();
        expect(screen.queryByText('No customer')).toBeNull();
    });

    it('offers no conversion an approved quote cannot make', () => {
        mount('approved');

        expect(screen.queryByRole('button', { name: /Convert to invoice/ })).toBeNull();
    });
});
