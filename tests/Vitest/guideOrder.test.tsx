import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, cleanup } from '@testing-library/react';

vi.mock('@/layouts/PublicLayout', () => ({
    default: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/web/components/GuideNavigation', () => ({ default: () => null }));

// The page marks the section in view; jsdom has no observer to do it with.
globalThis.IntersectionObserver = class {
    observe(): void {
        // Nothing scrolls in jsdom.
    }
    unobserve(): void {
        // Nothing was observed.
    }
    disconnect(): void {
        // Nothing was observed.
    }
} as unknown as typeof IntersectionObserver;

import PlatformGuidePage from '@/web/pages/PlatformGuidePage';
import { getNavTopics, ROLE_CLIENT, ROLE_CONTRACTOR, type GuideRole } from '@/data/guide-sections';
import type { User } from '@/types/user';

/** The ids of the index's sections, in the order the page shows them. */
function sectionsOnThePage(container: HTMLElement, role: GuideRole): string[] {
    const topics = getNavTopics(role).map((t) => t.id);
    return Array.from(container.querySelectorAll('section[id]'))
        .map((s) => s.id)
        .filter((id) => topics.includes(id));
}

// The index put "Booking by chat" eighth, and the page showed it fourth: the index jumped back.
describe('the guide’s index', () => {
    afterEach(cleanup);

    it.each([ROLE_CLIENT, ROLE_CONTRACTOR])('lists the %s sections in the order the page shows them', (role) => {
        // Signed in, the guide is the account's own.
        const user = { id: 1, is_contractor: role === ROLE_CONTRACTOR } as User;
        const { container } = render(<PlatformGuidePage user={user} />);

        expect(sectionsOnThePage(container, role)).toEqual(getNavTopics(role).map((t) => t.id));
    });
});
