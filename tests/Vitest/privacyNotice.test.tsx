import { describe, it, expect, afterEach, beforeEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent } from '@testing-library/react';
import { PrivacyUpdateNotice } from '@/components/layouts/PrivacyUpdateNotice';
import { PageShell } from '@/components/layouts/PageShell';

// The policy says users are told in the app when it changes; this delivery changed it.
describe('the privacy notice', () => {
    beforeEach(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-10-01T15:00:00Z'));
        // This test environment has no storage of its own: one that keeps what is set.
        const kept = new Map<string, string>();
        vi.stubGlobal('localStorage', {
            getItem: (key: string) => kept.get(key) ?? null,
            setItem: (key: string, value: string) => void kept.set(key, value),
            removeItem: (key: string) => void kept.delete(key),
            clear: () => {
                kept.clear();
            },
        });
    });
    afterEach(() => {
        cleanup();
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('tells an account made before the change, until it is closed', () => {
        render(<PrivacyUpdateNotice user={{ created_at: '2026-06-01T12:00:00Z' }} />);

        expect(screen.getByRole('status').textContent).toContain('We updated our privacy policy on Sep 26, 2026.');
        expect(screen.getByRole('link', { name: 'Read it' }).getAttribute('href')).toBe('/privacy-policy');

        fireEvent.click(screen.getByRole('button', { name: 'Close the privacy notice' }));
        expect(screen.queryByRole('status')).toBeNull();
        cleanup();
        render(<PrivacyUpdateNotice user={{ created_at: '2026-06-01T12:00:00Z' }} />);
        expect(screen.queryByRole('status')).toBeNull();
    });

    it('is on every portal page', () => {
        vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response('{}', { status: 200 }));
        vi.stubGlobal('matchMedia', (query: string) => ({
            matches: false,
            media: query,
            onchange: null,
            addEventListener: () => undefined,
            removeEventListener: () => undefined,
            addListener: () => undefined,
            removeListener: () => undefined,
            dispatchEvent: () => false,
        }));
        render(
            <PageShell
                user={{ id: 1, first_name: 'Maria', last_name: 'Lopez', created_at: '2026-06-01T12:00:00Z' } as never}
                profileContext={null}
                currentPage="client-appointments"
                title="Appointments"
            >
                <p>Your appointments</p>
            </PageShell>,
        );

        expect(screen.getByRole('status').textContent).toContain('We updated our privacy policy');
        vi.restoreAllMocks();
    });

    it('says nothing to an account made under the new policy, or a month on', () => {
        render(<PrivacyUpdateNotice user={{ created_at: '2026-09-27T12:00:00Z' }} />);
        expect(screen.queryByRole('status')).toBeNull();
        cleanup();

        vi.setSystemTime(new Date('2026-10-27T15:00:00Z'));
        render(<PrivacyUpdateNotice user={{ created_at: '2026-06-01T12:00:00Z' }} />);
        expect(screen.queryByRole('status')).toBeNull();
    });
});
