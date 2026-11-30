import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, waitFor } from '@testing-library/react';
import VerifyEmailPage from '@/web/pages/VerifyEmailPage';

// The boxes took one digit each, so the code the phone's keyboard offers from the email could not be filled in.
describe('the email code', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('is filled in whole from the keyboard and sent once', async () => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
        const fetchMock = vi
            .fn<(url: string, init: RequestInit) => Promise<unknown>>()
            .mockResolvedValue({ ok: true, json: () => Promise.resolve({ connected_to: 'Whitfield Fence & Deck' }) });
        vi.stubGlobal('fetch', fetchMock);
        render(<VerifyEmailPage user={null} email="rosa@example.test" />);

        const first = screen.getByLabelText<HTMLInputElement>('Digit 1 of 6');
        expect(first.getAttribute('autocomplete')).toBe('one-time-code');
        fireEvent.change(first, { target: { value: '482913' } });

        await waitFor(() => {
            expect(fetchMock).toHaveBeenCalledTimes(1);
        });
        expect(JSON.parse(fetchMock.mock.calls[0]?.[1].body as string)).toEqual({ code: '482913' });
        expect(
            await screen.findByText(
                "You're connected with Whitfield Fence & Deck. Their quotes, appointments, and invoices are in your account.",
            ),
        ).toBeTruthy();
    });

    it('still takes one digit at a time', () => {
        render(<VerifyEmailPage user={null} email="rosa@example.test" />);

        fireEvent.change(screen.getByLabelText('Digit 1 of 6'), { target: { value: '4' } });

        expect(screen.getByLabelText<HTMLInputElement>('Digit 1 of 6').value).toBe('4');
        expect(document.activeElement).toBe(screen.getByLabelText('Digit 2 of 6'));
    });
});
