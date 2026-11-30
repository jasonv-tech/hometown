import { describe, it, expect } from 'vitest';
import {
    appointmentSource,
    appointmentStatus,
    didNotHappenDescription,
    hasNoPriceYet,
    isCalledOff,
    isPastDue,
    stepTitle,
    teamCancelDescription,
} from '@/admin/lib/appointment-status';

// The panel said "Scheduled" of a job whose day had passed, which the pro lists to close.
describe('a job left open in the panel', () => {
    // 9 p.m. in Mississippi on Sep 28 is already Sep 29 in UTC.
    const evening = new Date('2026-09-29T02:00:00Z');

    it('reads To close for a job from an earlier day, where the jobs happen', () => {
        expect(isPastDue('scheduled', '2026-09-27T15:00:00Z', evening)).toBe(true);
        expect(appointmentStatus('scheduled', '2026-09-20T15:00:00Z').label).toBe('To close');
    });

    // At 2 PM the 11:00 job read "Scheduled" in the panel while the pro's pages asked how it went.
    it('reads To close once its hour has passed, as the pro reads it, and a closed one never does', () => {
        expect(isPastDue('scheduled', '2026-09-28T13:00:00Z', evening)).toBe(true);
        // 10 p.m. that night is still to come.
        expect(isPastDue('scheduled', '2026-09-29T03:00:00Z', evening)).toBe(false);
        expect(isPastDue('completed', '2026-09-20T15:00:00Z', evening)).toBe(false);
        expect(appointmentStatus('scheduled').label).toBe('Scheduled');
    });
});

// The Source column was a dash on every row: production keeps a code only for a phone call.
describe('where a booking came from', () => {
    it('names a phone call, Homie, or a booking put in by hand', () => {
        expect(appointmentSource('call_intake')).toBe('Phone call');
        expect(appointmentSource('quick_booking')).toBe('Phone call');
        // A booking the customer made in one tap from the app's feed was "Manual".
        expect(appointmentSource('app')).toBe('App');
        // A code the list doesn't know reads as words, not as a slug.
        expect(appointmentSource('booking_page')).toBe('Booking page');
        expect(appointmentSource(null, true)).toBe('Homie');
        expect(appointmentSource(null, false)).toBe('Manual');
    });
});

// A finished job with no price showed its estimate in the panel's lists, as if it were what was charged.
describe('a finished job with no price', () => {
    it('has no price yet, whatever its estimate, under an old status code too', () => {
        expect(hasNoPriceYet({ status: '5', price: null, price_min: 317, price_max: 475 })).toBe(true);
        expect(hasNoPriceYet({ status: 'work_complete', price: null })).toBe(true);
        expect(hasNoPriceYet({ status: 'completed', price: null, price_min: 317, price_max: 475 })).toBe(true);
        expect(hasNoPriceYet({ status: 'completed', price: '0.00' })).toBe(true);
        expect(hasNoPriceYet({ status: 'completed', price: '400.00', price_min: 317, price_max: 475 })).toBe(false);
        // A job ahead shows its estimate.
        expect(hasNoPriceYet({ status: 'scheduled', price: null, price_min: 317, price_max: 475 })).toBe(false);
    });
});

// A cancelled job's estimate read as money in the panel's lists, with the weight of a price paid.
describe('a job that was called off', () => {
    it('is cancelled or declined, under an old status code too', () => {
        expect([isCalledOff('cancelled'), isCalledOff('declined'), isCalledOff('6'), isCalledOff('3')]).toEqual([
            true,
            true,
            true,
            true,
        ]);
        expect([isCalledOff('scheduled'), isCalledOff('completed'), isCalledOff(null)]).toEqual([false, false, false]);
    });
});

// At 11:05 the panel offered "It didn't happen" for the 11:00 visit, and said nothing of a pro running late.
describe('closing a visit as not done from the panel', () => {
    const evening = new Date('2026-09-29T02:00:00Z');

    it('asks to check with the pro when the visit was today', () => {
        expect(didNotHappenDescription('2026-09-28T13:00:00Z', evening)).toMatch(
            /^This visit was today at 8:00 AM\. The pro may just be running late: check with them first\. /,
        );
        expect(didNotHappenDescription('2026-09-27T13:00:00Z', evening)).toMatch(
            /^We’ll tell the customer and the pro/,
        );
    });
});

// The panel said "the customer and the pro are told" of a customer who had texted STOP, and "the
// time opens up again" of an hour already gone.
describe('what the panel says the team ending a job does', () => {
    const evening = new Date('2026-09-29T02:00:00Z');

    it('says to call a customer who turned texts off', () => {
        expect(teamCancelDescription('2026-09-30T15:00:00Z', '(601) 555-3004', evening)).toBe(
            'The pro is told that our team called it off, and the time opens up again. The customer turned off texts from the pro’s line, so call the customer at (601) 555-3004. This can’t be undone.',
        );
        expect(didNotHappenDescription('2026-09-25T15:00:00Z', evening, '(601) 555-3004')).toContain(
            'so call the customer at (601) 555-3004.',
        );
        expect(didNotHappenDescription('2026-09-25T15:00:00Z', evening, '(601) 555-3004')).not.toContain(
            'tell the customer',
        );
    });

    // "Tell the customer the pro is on the way?" over "they turned off texts, call them".
    it('promises no text in the title to a customer who turned texts off', () => {
        expect([stepTitle('on_route', '(601) 555-3004'), stepTitle('in_progress', '(601) 555-3004')]).toEqual([
            'Mark this appointment as on the way?',
            'Mark this appointment as started?',
        ]);
        expect(stepTitle('on_route', null)).toBe('Tell the customer the pro is on the way?');
    });

    it('opens the time up again only while it is ahead', () => {
        expect(teamCancelDescription('2026-09-30T15:00:00Z', null, evening)).toBe(
            'The customer and the pro are told that our team called it off, and the time opens up again. This can’t be undone.',
        );
        expect(teamCancelDescription('2026-09-28T13:00:00Z', null, evening)).toBe(
            'The customer and the pro are told that our team called it off. This can’t be undone.',
        );
    });
});
