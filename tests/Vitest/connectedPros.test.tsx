import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import { ConnectedProsBlock } from '@/components/dashboard/client/ConnectedProsBlock';
import { FinishJoiningBlock } from '@/components/dashboard/client/FinishJoiningBlock';

// A customer who accepted a pro's invitation landed on a home that never named the pro, so it looked like nothing had
// happened.
const whitfield = {
    id: 1,
    name: 'Whitfield Fence & Deck',
    logo_url: null,
    brand_color: '#1d6f42',
    phone: '(601) 555-0142',
    email: 'office@whitfield.test',
    service: 'Fence repair',
};

describe('the pros a customer joined', () => {
    afterEach(cleanup);

    it('names the pro and how to reach them', () => {
        render(<ConnectedProsBlock companies={[whitfield]} />);

        expect(screen.getByRole('heading', { name: 'Your pro' })).toBeTruthy();
        expect(screen.getByText('Whitfield Fence & Deck')).toBeTruthy();
        expect(screen.getByText('Fence repair')).toBeTruthy();
        expect(screen.getByRole('link', { name: '(601) 555-0142' }).getAttribute('href')).toBe('tel:6015550142');
        expect(screen.getByRole('link', { name: 'Email' }).getAttribute('href')).toBe('mailto:office@whitfield.test');
    });

    it('offers no contact buttons the pro never filled in', () => {
        render(<ConnectedProsBlock companies={[{ ...whitfield, phone: null, email: null }]} />);

        expect(screen.queryByRole('link')).toBeNull();
    });

    it('shows nothing when no pro is linked', () => {
        const { container } = render(<ConnectedProsBlock companies={[]} />);

        expect(container.innerHTML).toBe('');
    });
});

describe('a customer who has not entered the email code yet', () => {
    afterEach(cleanup);

    it('says which pro is waiting and where to enter the code', () => {
        render(<FinishJoiningBlock invite={{ company_name: 'Whitfield Fence & Deck', email: 'rosa@example.test' }} />);

        expect(screen.getByRole('heading', { name: 'Connect with Whitfield Fence & Deck' })).toBeTruthy();
        expect(screen.getByText('rosa@example.test')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Enter code' }).getAttribute('href')).toBe('/verify-email');
    });

    // A verified account the owner took back with a reset or Google: the
    // invitation may be one a stranger picked, so the owner decides.
    it('asks a verified customer to review the invitation instead', () => {
        render(
            <FinishJoiningBlock
                invite={{
                    company_name: 'Whitfield Fence & Deck',
                    email: 'rosa@example.test',
                    accept_url: '/hub/invite/abc',
                }}
            />,
        );

        expect(screen.getByRole('link', { name: 'Review invitation' }).getAttribute('href')).toBe('/hub/invite/abc');
        expect(screen.queryByText(/Enter the code/)).toBeNull();
    });

    it('shows nothing once there is nothing to finish', () => {
        const { container } = render(<FinishJoiningBlock invite={null} />);

        expect(container.innerHTML).toBe('');
    });
});
