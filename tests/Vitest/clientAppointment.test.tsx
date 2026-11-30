import React from 'react';
import { describe, it, expect, afterEach, afterAll, beforeAll, vi } from 'vitest';
import { render, screen, cleanup, fireEvent } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));

import ClientAppointmentDetail from '@/web/pages/v2/client/ClientAppointmentDetail';

const JOB = {
    id: 12,
    status: 'scheduled',
    scheduled_at: '2026-10-09T15:00:00+00:00',
    service_title: 'Gate repair',
    company: { id: 4, name: 'Whitfield Fence & Deck', logo_url: null, phone: null },
    can_cancel: true,
};

function mount(appointment: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['appointment'] = JSON.stringify({ ...JOB, ...appointment });
    root.dataset['messages'] = JSON.stringify([]);
    document.body.appendChild(root);
    return render(<ClientAppointmentDetail user={null} profileContext={null} />, { container: root });
}

// A declined booking showed "Declined", an empty step bar and an open message
// box, with no word on what happens now; a moved one showed the bar empty.
/** The fixtures' dates are fixed, so the clock is too: "ahead" must not depend on the day the suite runs. */
function onAFixedDay(): void {
    beforeAll(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-10-02T15:00:00Z'));
    });
    afterAll(() => vi.useRealTimers());
    afterEach(cleanup);
}

describe('the customer’s appointment page', () => {
    onAFixedDay();

    it('says a declined booking will not go ahead, and offers another pro', () => {
        mount({ status: 'declined' });

        expect(screen.getByText('This appointment won’t go ahead. Homie can find you another pro.')).toBeTruthy();
        expect(screen.getByRole('link', { name: /Find another pro/ }).getAttribute('href')).toBe(
            `/portal/chat?q=${encodeURIComponent('I need Gate repair.')}`,
        );
        expect(screen.queryByPlaceholderText(/message/i)).toBeNull();
        expect(screen.getByText('No messages.')).toBeTruthy();
    });

    // A cancelled one opened with no way forward, while its email offered Book again.
    it('offers a cancelled appointment the email’s Book again', () => {
        mount({
            status: 'cancelled',
            cancelled_note: 'Whitfield Fence & Deck cancelled your Gate repair appointment.',
        });

        // Who called it off, as the email and the notice say it.
        expect(
            screen.getByText(
                'Whitfield Fence & Deck cancelled your Gate repair appointment. Homie can find you a new time, or another pro.',
            ),
        ).toBeTruthy();
        expect(screen.getByRole('link', { name: /Book again/ }).getAttribute('href')).toBe(
            `/portal/chat?q=${encodeURIComponent('I need Gate repair.')}`,
        );
        expect(screen.queryByPlaceholderText(/message/i)).toBeNull();

        // A business that closed its account can't be booked again: the button says what Homie can do.
        cleanup();
        mount({
            status: 'cancelled',
            cancelled_note: 'Whitfield Fence & Deck closed their account, so your Gate repair appointment is off.',
            cancelled_next: 'Homie can find you another pro.',
            cancelled_action: 'Find another pro',
        });
        expect(screen.getByRole('link', { name: /Find another pro/ })).toBeTruthy();
        expect(screen.queryByRole('link', { name: /Book again/ })).toBeNull();
    });

    // A booking Homie made with no address asked for nothing: the ask only knew a bare ZIP.
    it('asks for the street when the booking has none, with or without its area', () => {
        mount({ ask_for_street: true, service_area: 'Biloxi, MS 39531' });
        expect(screen.getByText('Area')).toBeTruthy();
        expect(screen.getByText('Biloxi, MS 39531')).toBeTruthy();
        expect(
            screen.getByText(
                'Whitfield Fence & Deck doesn’t have your street address yet. Add it so they know where to go.',
            ),
        ).toBeTruthy();

        cleanup();
        mount({ ask_for_street: true, service_area: null });
        expect(screen.getByText('Address')).toBeTruthy();
        expect(screen.getByPlaceholderText('12 Pine St, Biloxi')).toBeTruthy();
    });
});

describe('the customer’s appointment page, as it moves along', () => {
    onAFixedDay();

    it('shows a moved booking on its first step', () => {
        mount({ status: 'rescheduled' });

        expect(screen.getByText('Scheduled').className).toContain('font-semibold');
        expect(screen.getByText('No messages yet. Say hello to Whitfield Fence & Deck.')).toBeTruthy();
    });

    // Cancelled on the day after its hour, the customer read "the time opens up again" of a time gone.
    it('opens the time up again only while it is ahead', async () => {
        mount({ scheduled_at: new Date(Date.now() - 2 * 3600_000).toISOString() });
        fireEvent.click(screen.getByRole('button', { name: /Cancel appointment/ }));
        expect(await screen.findByText('Whitfield Fence & Deck gets a message. This can’t be undone.')).toBeTruthy();

        cleanup();
        mount({});
        fireEvent.click(screen.getByRole('button', { name: /Cancel appointment/ }));
        expect(
            await screen.findByText(
                'Whitfield Fence & Deck gets a message, and the time opens up again. This can’t be undone.',
            ),
        ).toBeTruthy();
    });

    // The email said the visit was taken off the calendar; the page's badge said "Cancelled".
    it('says a visit that didn’t happen didn’t happen', () => {
        mount({
            status: 'cancelled',
            did_not_happen: true,
            cancelled_note: 'You told us your Gate repair visit didn’t happen, so it’s off the calendar.',
        });

        expect(screen.getByText('Didn’t happen')).toBeTruthy();
        expect(screen.queryByText('Cancelled')).toBeNull();
    });

    // "Cancel" sat beside "Cancel appointment", and with no business name the sentence began "your pro".
    it('keeps the appointment with "Keep it", and starts a sentence with a capital', async () => {
        mount({ company: null });
        fireEvent.click(screen.getByRole('button', { name: /Cancel appointment/ }));

        expect(
            await screen.findByText('Your pro gets a message, and the time opens up again. This can’t be undone.'),
        ).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Keep it' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Cancel' })).toBeNull();
    });
});
