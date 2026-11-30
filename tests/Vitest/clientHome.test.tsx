import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/web/components/shared/ClientAssistantBar', () => ({ ClientAssistantBar: () => null }));

import ClientDashboard from '@/web/pages/v2/client/ClientDashboard';
import { present } from './support/present';

const PRO = {
    id: 4,
    name: 'Whitfield Fence & Deck',
    logo_url: null,
    brand_color: '#1d6f42',
    phone: null,
    email: null,
    service: 'Fence repair',
};

function mount(props: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    for (const [key, value] of Object.entries(props)) {
        root.dataset[key.replace(/-([a-z])/g, (dashed: string) => dashed.charAt(1).toUpperCase())] =
            JSON.stringify(value);
    }
    document.body.appendChild(root);
    return render(<ClientDashboard user={null} profileContext={null} />, { container: root });
}

// With a pro and no finished work, the reviews block sat alone in its row with nothing to review.
describe('the customer’s home', () => {
    afterEach(cleanup);

    it('asks for no review before the pro has finished any work', () => {
        mount({ 'connected-companies': [PRO] });

        expect(screen.getByText('Your pro')).toBeTruthy();
        expect(screen.queryByText('Reviews')).toBeNull();
    });

    it('asks once the pro has finished a job', () => {
        const done = {
            id: 9,
            scheduled_at: '2026-09-20T15:00:00+00:00',
            status: 'completed',
            company: PRO,
            listing: { id: 1, title: 'Fence repair' },
        };
        mount({ 'connected-companies': [PRO], 'recent-completed': [done], 'pending-reviews': [done] });

        expect(screen.getByText('Reviews')).toBeTruthy();
    });

    // After a password reset the email is verified and the invitation waits to be accepted; the greeting must not
    // offer to find a local pro.
    it('says what is left when an invitation waits to be accepted', () => {
        mount({
            'pending-invite': {
                company_name: 'Whitfield Fence & Deck',
                email: 'rosa@example.test',
                accept_url: '/hub/invite/abc',
            },
        });

        expect(screen.getByText('One step left: accept the invitation from Whitfield Fence & Deck.')).toBeTruthy();
        expect(screen.queryByText(/find a local pro/)).toBeNull();
    });

    it('keeps it for customers who found their pros here', () => {
        mount({});

        expect(screen.getByText('Reviews')).toBeTruthy();
    });

    // "Completed, 2w ago" for a job closed this morning: the feed counted from the visit's hour.
    it('says a finished job was done when it was marked done', () => {
        const markedDone = new Date(Date.now() - 2 * 3600_000).toISOString();
        const done = {
            id: 9,
            scheduled_at: new Date(Date.now() - 14 * 86_400_000).toISOString(),
            completed_at: markedDone,
            status: 'completed',
            company: PRO,
            title: 'Fence repair',
        };
        mount({ 'connected-companies': [PRO], 'recent-completed': [done] });

        const row = present(screen.getByText(/Completed · Fence repair/).closest('a'), 'the row');
        expect(row.textContent).toContain('2h ago');
    });
});
