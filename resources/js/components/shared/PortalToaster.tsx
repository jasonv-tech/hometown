import type { ReactElement } from 'react';
import React, { useEffect, useState } from 'react';
import { Toaster } from 'sonner';

/** Sonner's own phone breakpoint. */
const WIDE = '(min-width: 600px)';

/**
 * On a computer, toasts sit at the bottom right, clear of each page's title and actions such as "Invite a customer". On
 * a phone they drop from the top, under the header. A bar pinned to the
 * bottom of the page lifts them with {@link useToastsAbove}.
 */
export function PortalToaster(): ReactElement {
    const [wide, setWide] = useState(() => window.matchMedia(WIDE).matches);

    useEffect(() => {
        const media = window.matchMedia(WIDE);
        const update = () => {
            setWide(media.matches);
        };
        media.addEventListener('change', update);
        return () => {
            media.removeEventListener('change', update);
        };
    }, []);

    return (
        <Toaster
            position={wide ? 'bottom-right' : 'top-center'}
            offset={{ bottom: 'var(--toast-offset-bottom, 24px)', right: 24 }}
            mobileOffset={{ top: 64, left: 16, right: 16 }}
            closeButton
            richColors
            theme="light"
        />
    );
}

/**
 * Keeps toasts above a bar pinned to the bottom of the page while the bar is on screen, however tall it grows. The
 * client portal's assistant bar is 620 px wide in the middle: below 1,380 px of width a toast at the bottom right
 * covered its send button.
 */
export function useToastsAbove(bar: React.RefObject<HTMLElement | null>): void {
    useEffect(() => {
        const element = bar.current;
        if (!element) return;
        const root = document.documentElement;
        const lift = () => {
            const clearance = window.innerHeight - element.getBoundingClientRect().top + 12;
            root.style.setProperty('--toast-offset-bottom', `${String(Math.max(24, Math.round(clearance)))}px`);
        };

        lift();
        const observer = new ResizeObserver(lift);
        observer.observe(element);
        window.addEventListener('resize', lift);
        return () => {
            observer.disconnect();
            window.removeEventListener('resize', lift);
            root.style.removeProperty('--toast-offset-bottom');
        };
    }, [bar]);
}
