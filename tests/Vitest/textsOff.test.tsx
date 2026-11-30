import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import { TextsOffNote } from '@/web/components/shared/TextsOff';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));

import ContractorProjectDetail from '@/web/pages/v2/ContractorProjectDetail';

// A customer known only by the number showed it four times in one card: as the name, twice in the note and as the phone.
// The number is the tappable line under the note, so the note gives it no more.
describe('the note on a job whose customer turned texts off', () => {
    afterEach(cleanup);

    it('names the customer and says to call', () => {
        render(<TextsOffNote name="Jane Porter" />);
        expect(
            screen.getByText(
                'Jane Porter turned off texts, so they won’t hear about this job by text. Call them instead.',
            ),
        ).toBeTruthy();
        expect(screen.queryByRole('link')).toBeNull();
    });

    it('does not use the number as the name', () => {
        render(<TextsOffNote name="(601) 555-3004" />);
        expect(screen.getByText(/^This customer turned off texts/)).toBeTruthy();
        expect(screen.queryAllByText(/555-3004/)).toHaveLength(0);
    });
});

// The job page gave a customer's number three times: in the note, as the phone, and in "ask (601) 555-3004 for it".
describe('the job page of a customer who turned texts off', () => {
    afterEach(cleanup);

    function mount(customer: Record<string, unknown>) {
        document.body.innerHTML = '';
        const root = document.createElement('div');
        root.id = 'web-app';
        root.dataset['project'] = JSON.stringify({
            id: 9,
            title: 'Gate repair',
            status: 'scheduled',
            past_due: false,
            scheduled_at: '2026-10-02T15:00:00+00:00',
            price: null,
            price_min: 150,
            price_max: 220,
            address: null,
            needs_street: true,
            area: 'Biloxi, MS 39531',
            details: null,
            customer: { email: null, texts_off: true, ...customer },
            awaiting_acceptance: false,
            rating: null,
            review: null,
            invoice_client_id: null,
            thread_id: null,
            histories: [],
        });
        document.body.appendChild(root);
        render(<ContractorProjectDetail user={null} profileContext={null} />, { container: root });
    }

    it('gives the number once, as the line to call', () => {
        mount({ name: '(601) 555-3004', phone: '+16015553004' });

        expect(screen.getAllByText(/555-3004/)).toHaveLength(1);
        expect(screen.getByRole('link', { name: '(601) 555-3004' }).getAttribute('href')).toBe('tel:+16015553004');
        expect(screen.getByText(/No street address yet: ask the customer for it/)).toBeTruthy();
    });
});
