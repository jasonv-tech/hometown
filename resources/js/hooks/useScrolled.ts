import { useSyncExternalStore } from 'react';

function onScroll(change: () => void): () => void {
    window.addEventListener('scroll', change, { passive: true });
    return () => {
        window.removeEventListener('scroll', change);
    };
}

/** True once the page has scrolled past the threshold, in pixels. */
export function useScrolled(threshold = 50): boolean {
    return useSyncExternalStore(
        onScroll,
        () => window.scrollY > threshold,
        () => false,
    );
}
