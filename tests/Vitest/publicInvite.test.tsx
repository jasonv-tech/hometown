import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import PublicInvite from '@/web/pages/public/PublicInvite';

const COMPANY = {
    name: 'Whitfield Fence & Deck',
    logo_url: null,
    brand_color: '#1d6f42',
    phone: null,
    email: null,
    website: null,
};

function mount(invite: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['invite'] = JSON.stringify({
        token: 'x'.repeat(64),
        state: 'open',
        viewer: 'guest',
        inviter_name: 'Dale',
        first_name: 'Rosa',
        service_type: null,
        message: null,
        company: COMPANY,
        accepted_by: null,
        accepted_at: null,
        ...invite,
    });
    document.body.appendChild(root);
    return render(<PublicInvite />, { container: root });
}

describe('the page an invitation link opens', () => {
    afterEach(cleanup);

    // "Rosa, Dale from Whitfield Fence & Deck invited you" read as a list of two people.
    it('greets the customer on a line of their own', () => {
        mount({});

        expect(screen.getByText('Hi Rosa,')).toBeTruthy();
        expect(
            screen.getByText(
                'Dale from Whitfield Fence & Deck invited you to see your quotes, appointments, and invoices online.',
            ),
        ).toBeTruthy();
    });

    it('skips the greeting when the pro gave no name', () => {
        mount({ first_name: null, inviter_name: null });

        expect(screen.queryByText(/^Hi /)).toBeNull();
        expect(
            screen.getByText(
                'Whitfield Fence & Deck invited you to see your quotes, appointments, and invoices online.',
            ),
        ).toBeTruthy();
    });

    // Without a company name the label and the heading both said "Invitation".
    it('says "Invitation" once when the company has no name', () => {
        mount({ inviter_name: null, company: { ...COMPANY, name: null } });

        expect(screen.getAllByText('Invitation')).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe('Invitation');
        expect(screen.getByText("You're invited to see your quotes, appointments, and invoices online.")).toBeTruthy();
    });
});
