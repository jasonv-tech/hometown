import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import LoginPage from '@/web/pages/LoginPage';
import { present } from './support/present';

// Someone sent here by the link in a verification email read "Welcome back" and nothing about why.
describe('the sign-in page', () => {
    afterEach(() => {
        cleanup();
        document.body.innerHTML = '';
        window.history.replaceState({}, '', '/');
    });

    it('says what signing in finishes when a verification link sent them', () => {
        window.history.replaceState({}, '', `/login?return_to=${encodeURIComponent('/email/verify/abc123')}`);
        render(<LoginPage />);

        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe('Sign in to verify your email');
        expect(screen.getByText('Use the email and password you signed up with.')).toBeTruthy();
        // Google would replace the password they just created.
        expect(screen.queryByText('Continue with Google')).toBeNull();
        expect(screen.queryByText('Create one')).toBeNull();
    });

    it('fills in the email the link belongs to and waits on the password', () => {
        window.history.replaceState({}, '', `/login?return_to=${encodeURIComponent('/email/verify/abc123')}`);
        document.body.innerHTML = '<div id="web-app" data-page="login" data-email="rosa@example.test"></div>';
        render(<LoginPage />, { container: present(document.getElementById('web-app'), 'the page root') });

        expect(screen.getByLabelText<HTMLInputElement>('Email').value).toBe('rosa@example.test');
        expect(document.activeElement).toBe(screen.getByLabelText('Password'));
    });

    it('greets everyone else as before', () => {
        window.history.replaceState({}, '', '/login');
        render(<LoginPage />);

        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe('Sign in to your account');
        expect(screen.getByText('Continue with Google')).toBeTruthy();
    });
});
