import React from 'react';
import { describe, it, expect, vi, afterEach, beforeEach } from 'vitest';
import { render, screen, fireEvent, cleanup } from '@testing-library/react';

// A blank page from the spam check is not a thank-you: only an answer that says it was sent is a success.
vi.mock('@/web/components/landing/GlassNavbar', () => ({ GlassNavbar: () => null }));
vi.mock('@/web/components/landing/AuroraBackground', () => ({ AuroraBackground: () => null }));
vi.mock('@/components/shared/FooterExtended', () => ({ FooterExtended: () => null }));
vi.mock('@/components/shared/Reveal', () => ({
    Reveal: ({ children }: { children: React.ReactNode }) => <>{children}</>,
}));

import ContactPageV2 from '@/web/pages/landing-v2/ContactPageV2';
import { present } from './support/present';

function mount(sender: { name: string | null; email: string | null } | null = null) {
    document.head.innerHTML = '<meta name="csrf-token" content="csrf-1">';
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['honeypot'] = JSON.stringify({
        name: 'my_name_Ab12',
        valid_from_field: 'valid_from',
        valid_from: 'signed-time',
    });
    if (sender) root.dataset['sender'] = JSON.stringify(sender);
    document.body.appendChild(root);
    return render(<ContactPageV2 />, { container: root });
}

const scrolled = vi.fn();

function send(): void {
    fireEvent.submit(present(screen.getByRole('button', { name: 'Send message' }).closest('form'), 'the form'));
}

describe('the contact page', () => {
    beforeEach(() => {
        // jsdom has no layout to scroll.
        Element.prototype.scrollIntoView = scrolled;
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('sends the spam check fields the server gave it', async () => {
        const fetchMock = vi.fn(() => Promise.resolve(new Response(JSON.stringify({ sent: true }), { status: 200 })));
        vi.stubGlobal('fetch', fetchMock);
        mount();

        send();

        expect(await screen.findByText('Your message is with our team.')).toBeTruthy();
        const body = (fetchMock.mock.calls[0] as unknown as [string, RequestInit])[1].body as FormData;
        expect(body.get('my_name_Ab12')).toBe('');
        expect(body.get('valid_from')).toBe('signed-time');
    });

    it('does not call a blank answer a success', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response('', { status: 200 }))),
        );
        mount();

        send();

        expect(
            await screen.findByText('Your message didn’t go through. Try again, or call us at (601) 385-1449.'),
        ).toBeTruthy();
        expect(screen.queryByText('Your message is with our team.')).toBeNull();
    });

    it('asks a guest who they are', () => {
        mount();

        expect(screen.getByLabelText('Your name')).toBeTruthy();
        expect(screen.getByLabelText('Email')).toBeTruthy();
    });

    // It asked someone signed in for a name and an address the server then ignored.
    it('names the account of someone signed in instead of asking', () => {
        mount({ name: 'Maria Lopez', email: 'maria@example.test' });

        expect(screen.queryByLabelText('Your name')).toBeNull();
        expect(screen.queryByLabelText('Email')).toBeNull();
        expect(screen.getByText('Maria Lopez · maria@example.test')).toBeTruthy();
    });

    it('tells someone signed in where the answer will be, with the focus on it', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(() => Promise.resolve(new Response(JSON.stringify({ sent: true }), { status: 200 }))),
        );
        mount({ name: 'Maria Lopez', email: 'maria@example.test' });

        send();

        const heading = await screen.findByText('Your message is with our team.');
        expect(document.activeElement).toBe(heading);
        expect(screen.getByText(/We’ll answer in Support in your account and email you when we do\./)).toBeTruthy();
        expect(scrolled).toHaveBeenCalled();
    });
});
