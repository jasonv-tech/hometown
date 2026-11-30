import { useRef, type ReactElement } from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, cleanup } from '@testing-library/react';
import { toast } from 'sonner';
import { PortalToaster, useToastsAbove } from '@/components/shared/PortalToaster';

/** The toaster sonner draws, once it has. */
function toasterIn(container: HTMLElement): HTMLElement {
    const toaster = container.ownerDocument.querySelector<HTMLElement>('[data-sonner-toaster]');
    if (!toaster) throw new Error('no toaster on the page');
    return toaster;
}

function screenOf(wide: boolean): void {
    vi.stubGlobal('matchMedia', (query: string) => ({
        matches: wide,
        media: query,
        addEventListener: () => undefined,
        removeEventListener: () => undefined,
    }));
}

// At the top right, the toast covered the page's own action.
describe('where a toast shows up', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('is the bottom right on a computer', async () => {
        screenOf(true);
        const { container } = render(<PortalToaster />);
        toast('Link copied');

        await vi.waitFor(() => {
            expect(container.ownerDocument.querySelector('[data-sonner-toaster]')).toBeTruthy();
        });
        const toaster = toasterIn(container);
        expect(toaster.getAttribute('data-y-position')).toBe('bottom');
        expect(toaster.getAttribute('data-x-position')).toBe('right');
    });

    it('is the top on a phone', async () => {
        screenOf(false);
        const { container } = render(<PortalToaster />);
        toast('Link copied');

        await vi.waitFor(() => {
            expect(container.ownerDocument.querySelector('[data-sonner-toaster]')).toBeTruthy();
        });
        expect(toasterIn(container).getAttribute('data-y-position')).toBe('top');
    });

    // The site is light only: a toast is light whatever the computer's theme.
    it('is always light', async () => {
        screenOf(true);
        const { container } = render(<PortalToaster />);
        toast('Price saved');

        await vi.waitFor(() => {
            expect(container.ownerDocument.querySelector('[data-sonner-toaster]')).toBeTruthy();
        });
        expect(toasterIn(container).getAttribute('data-sonner-theme')).toBe('light');
    });
});

// Below 1,380 px of width the toast covered the send button of the client portal's assistant bar, pinned to the bottom.
describe('a bar pinned to the bottom', () => {
    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    function Bar(): ReactElement {
        const barRef = useRef<HTMLDivElement>(null);
        useToastsAbove(barRef);
        return <div ref={barRef} />;
    }

    it('lifts the toasts above itself while it is on screen', async () => {
        screenOf(true);
        vi.stubGlobal(
            'ResizeObserver',
            class {
                observe(): void {
                    // jsdom does not lay anything out: there is no size to watch.
                }
                disconnect(): void {
                    // Nothing was watched.
                }
            },
        );
        vi.stubGlobal('innerHeight', 900);
        vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({ top: 814 } as DOMRect);

        const { container, unmount } = render(
            <>
                <PortalToaster />
                <Bar />
            </>,
        );
        toast('Link copied');

        expect(document.documentElement.style.getPropertyValue('--toast-offset-bottom')).toBe('98px');
        await vi.waitFor(() => {
            expect(container.ownerDocument.querySelector('[data-sonner-toaster]')).toBeTruthy();
        });
        expect(toasterIn(container).style.getPropertyValue('--offset-bottom')).toBe('var(--toast-offset-bottom, 24px)');

        unmount();
        expect(document.documentElement.style.getPropertyValue('--toast-offset-bottom')).toBe('');
        vi.restoreAllMocks();
    });
});
