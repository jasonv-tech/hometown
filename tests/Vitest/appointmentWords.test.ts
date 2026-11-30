import { describe, it, expect } from 'vitest';
import { appointmentStatus } from '@/admin/lib/appointment-status';
import { customerName, formatAppointmentTime, formatPhone } from '@/lib/formatters';
import { formatPhone as formatPhoneInPanel } from '@/admin/lib/formatters';

// The words people read about a job: its status, when it happens, who it is for.

describe('an appointment status', () => {
    it('reads as a word, from the word the system stores', () => {
        expect(appointmentStatus('on_route')).toMatchObject({ label: 'On the way', tone: 'primary' });
        expect(appointmentStatus('completed')).toMatchObject({ label: 'Completed', tone: 'success' });
    });

    it('reads older rows that still carry a number', () => {
        expect(appointmentStatus(6).label).toBe('Cancelled');
        expect(appointmentStatus('2').label).toBe('Scheduled');
    });

    it('turns a status it does not know into words, never an underscore', () => {
        expect(appointmentStatus('waiting_on_parts')).toMatchObject({ label: 'Waiting on parts', tone: 'neutral' });
        expect(appointmentStatus(null).label).toBe('Unknown');
    });
});

describe('when a job happens', () => {
    it('is told in Mississippi time, whatever the browser says', () => {
        // 01:00 UTC on the 26th is 8 p.m. on the 25th where the job is.
        expect(formatAppointmentTime('2026-09-26T01:00:00Z')).toBe('Fri, Sep 25, 8:00 PM');
    });

    it('is empty when there is no date or it cannot be read', () => {
        expect(formatAppointmentTime(null)).toBe('');
        expect(formatAppointmentTime('not a date')).toBe('');
    });
});

describe('a phone number', () => {
    it('reads as a US number in the portal and the panel alike', () => {
        for (const format of [formatPhone, formatPhoneInPanel]) {
            expect(format('+16013851449')).toBe('(601) 385-1449');
            expect(format('601.385.1449')).toBe('(601) 385-1449');
            expect(format('+44 20 7946 0958')).toBe('+44 20 7946 0958');
            expect(format(null)).toBe('');
        }
    });
});

describe('a customer as the pro knows them', () => {
    it('is the name, or else the phone, or else the email', () => {
        expect(customerName({ first_name: 'Maria', last_name: 'Lopez' })).toBe('Maria Lopez');
        expect(customerName({ phone_e164: '+16015550143', email: 'maria@example.test' })).toBe('(601) 555-0143');
        expect(customerName({ email: 'maria@example.test' })).toBe('maria@example.test');
        expect(customerName({})).toBeNull();
        expect(customerName(null)).toBeNull();
    });
});
