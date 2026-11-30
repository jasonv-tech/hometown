import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import { NextAppointmentBlock } from '@/components/dashboard/client/NextAppointmentBlock';
import { CompanyBadge } from '@/components/shared/CompanyBadge';

// A customer invited by a pro must not be offered a match with another local pro under "You're connected with" that
// pro.
describe('the home of a customer invited by a pro', () => {
    afterEach(cleanup);

    it('waits on their pro instead of offering to match them with another', () => {
        render(<NextAppointmentBlock maturity="new" pro="Whitfield Fence & Deck" />);

        expect(screen.getByText('No appointments yet')).toBeTruthy();
        expect(screen.getByText('When Whitfield Fence & Deck schedules your work, it shows up here.')).toBeTruthy();
        expect(screen.queryByText(/match you/)).toBeNull();
    });

    it('still helps everyone else find a pro', () => {
        render(<NextAppointmentBlock maturity="new" />);

        expect(screen.getByText('When you book a pro, the visit shows up here with its time and status.')).toBeTruthy();
        expect(screen.getByRole('link', { name: /Find a pro/ }).getAttribute('href')).toContain('/portal/chat');
    });
});

describe('the pro’s badge on their quote and invitation', () => {
    afterEach(cleanup);

    it('draws the initials in the pro’s color, readable in both themes, in the home’s square', () => {
        const { container } = render(<CompanyBadge name="Whitfield Fence" brandColor="#1d6f42" />);
        const badge = container.firstElementChild as HTMLElement;

        expect(badge.textContent).toBe('WF');
        expect(badge.className).toContain('rounded-xl');
        expect(badge.style.getPropertyValue('--initials')).toBe('#1d6f42');
        expect(badge.style.getPropertyValue('--initials-dark')).not.toBe('#1d6f42');
    });
});
