import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, cleanup } from '@testing-library/react';

// The section reveals itself as it scrolls in; the pictures are what is under test.
vi.mock('@/components/shared/Reveal', () => ({
    Reveal: ({ children, className }: { children: React.ReactNode; className?: string }) => (
        <div className={className}>{children}</div>
    ),
}));

import { PlatformShowcase } from '@/web/components/landing/PlatformShowcase';
import { present } from './support/present';

// On a phone the computer's page shrank to a quarter and could not be read: each screen has the
// phone's own picture. The site is light only, so there is one picture per screen.
describe('the For pros pictures', () => {
    afterEach(cleanup);

    it('give every screen one picture, with the phone’s own', () => {
        const { container } = render(<PlatformShowcase />);
        const pictures = Array.from(container.querySelectorAll('picture'));

        expect(pictures).toHaveLength(6);
        for (const picture of pictures) {
            const img = present(picture.querySelector('img'), 'the image');
            const phone = present(picture.querySelector('source'), 'the phone source');
            expect(img.getAttribute('src')).toMatch(/^\/images\/screenshots\/contractor-[a-z-]+\.webp\?v=\d{8}$/);
            expect(img.getAttribute('src')).not.toMatch(/-dark\.webp/);
            expect(phone.getAttribute('media')).toBe('(max-width: 639px)');
            expect(phone.getAttribute('srcset')).toBe(
                (img.getAttribute('src') ?? '').replace('.webp?', '-phone.webp?'),
            );
        }
    });
});
