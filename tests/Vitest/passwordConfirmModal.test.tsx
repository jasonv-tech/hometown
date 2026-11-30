import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, cleanup, waitFor } from '@testing-library/react';
import { usePasswordConfirm, sendJson } from '@/components/security/usePasswordConfirm';

// A 423 from a sensitive write opens the password dialog; after the password the same request goes
// out once more, and a cancel leaves it unsent.

function Harness({ onResult }: { onResult: (status: number | null) => void }): React.ReactElement {
    const { run, dialog } = usePasswordConfirm();
    const create = async (): Promise<void> => {
        const result = await run(() => sendJson('/portal/developer/keys', 'POST', { name: 'Server' }));
        onResult(result?.status ?? null);
    };
    return (
        <>
            <button
                onClick={() => {
                    void create();
                }}
            >
                Create
            </button>
            {dialog}
        </>
    );
}

function reply(status: number, body: Record<string, unknown>) {
    return Promise.resolve(
        new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }),
    );
}

describe('the password confirmation dialog', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('asks for the password and sends the write again', async () => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
        const fetch = vi
            .fn()
            .mockImplementationOnce(() =>
                reply(423, { code: 'password_confirmation_required', set_password_url: null }),
            )
            .mockImplementationOnce(() => reply(422, { errors: { password: ['That password is not right.'] } }))
            .mockImplementationOnce(() => reply(200, { confirmed_until: '2026-10-09T15:10:00Z' }))
            .mockImplementationOnce(() => reply(201, { key: {} }));
        vi.stubGlobal('fetch', fetch);
        const onResult = vi.fn();
        render(<Harness onResult={onResult} />);

        fireEvent.click(screen.getByRole('button', { name: 'Create' }));
        const field = await screen.findByLabelText('Password');
        fireEvent.change(field, { target: { value: 'wrong' } });
        fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));
        expect((await screen.findByRole('alert')).textContent).toBe('That password is not right.');

        fireEvent.change(screen.getByLabelText('Password'), { target: { value: 'right' } });
        fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        await waitFor(() => {
            expect(onResult).toHaveBeenCalledWith(201);
        });
        expect(fetch).toHaveBeenCalledTimes(4);
        expect(fetch.mock.calls[3]?.[0]).toBe('/portal/developer/keys');
        const [, init] = fetch.mock.calls[2] as [string, RequestInit];
        expect(JSON.parse(init.body as string)).toEqual({ password: 'right' });
    });

    it('sends nothing more when cancelled, and points an account with no password to set one', async () => {
        const fetch = vi
            .fn()
            .mockImplementationOnce(() =>
                reply(423, { code: 'password_confirmation_required', set_password_url: '/reset-password' }),
            );
        vi.stubGlobal('fetch', fetch);
        const onResult = vi.fn();
        render(<Harness onResult={onResult} />);

        fireEvent.click(screen.getByRole('button', { name: 'Create' }));
        expect((await screen.findByRole('link', { name: 'Set a password' })).getAttribute('href')).toBe(
            '/reset-password',
        );
        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        await waitFor(() => {
            expect(onResult).toHaveBeenCalledWith(null);
        });
        expect(fetch).toHaveBeenCalledTimes(1);
    });
});
