import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, waitFor } from '@testing-library/react';
import RegisterPage from '@/web/pages/RegisterPage';

// A customer invited by a pro is not asked to pick a role on sign-up: picking the wrong one would drop the invitation.
function mount(invite: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['invite'] = JSON.stringify(invite);
    document.body.appendChild(root);
    return render(<RegisterPage />, { container: root });
}

describe('sign-up from an invitation', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('goes straight to a customer account for someone a pro invited', () => {
        const token = 'x'.repeat(64);
        mount({
            kind: 'client',
            code: token,
            email: 'maria@example.test',
            first_name: 'Maria',
            company_name: 'Whitfield Fence',
        });

        expect(screen.getByText('Tell us about yourself')).toBeTruthy();
        expect(screen.queryByRole('button', { name: /^Pro\b/ })).toBeNull();
        expect(screen.getByLabelText<HTMLInputElement>(/First name/).value).toBe('Maria');
        expect(
            screen.getByText('Whitfield Fence invited you. Sign up to see their quotes, appointments, and invoices.'),
        ).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Sign in' }).getAttribute('href')).toBe(
            `/login?return_to=${encodeURIComponent(`/hub/invite/${token}`)}`,
        );
    });

    // The page sent everyone to the portal, so an invited customer never saw the code step and was never added to the
    // pro.
    it('asks the invited customer for the email code next', async () => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response('{}', { status: 200 }))),
        );
        vi.stubGlobal('location', { href: '', search: '' });
        vi.stubGlobal('localStorage', { getItem: () => null, setItem: () => undefined, removeItem: () => undefined });
        mount({
            kind: 'client',
            code: 'x'.repeat(64),
            email: 'maria@example.test',
            first_name: 'Maria',
            company_name: 'Whitfield Fence',
        });

        fireEvent.click(screen.getByRole('button', { name: 'Create account' }));

        await waitFor(() => {
            expect(window.location.href).toBe('/verify-email');
        });
    });

    it('still starts a contractor invited by a contractor as a provider', () => {
        mount({ kind: 'contractor', code: 'NETWORK42', email: 'friend@example.test', inviter_name: 'Dana' });

        expect(screen.getByRole('button', { name: /^Pro\b/ }).getAttribute('aria-pressed')).toBe('true');
    });
});
