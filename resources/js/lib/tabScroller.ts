import * as React from 'react';

/**
 * A row of tabs wider than its box scrolls sideways. This says whether more of
 * the row is off to the right, for a faded edge that shows it, and brings the
 * chosen tab into view whenever it changes, so a chosen tab is never hidden.
 */
export function useTabScroller<T extends HTMLElement>(activeSelector: string): [React.RefObject<T>, boolean] {
    const ref = React.useRef<T>(null);
    const [more, setMore] = React.useState(false);

    React.useEffect(() => {
        const el = ref.current;
        if (!el) return;
        const check = () => {
            setMore(el.scrollWidth > el.clientWidth + 1 && el.scrollLeft + el.clientWidth < el.scrollWidth - 1);
        };
        const reveal = () => {
            const active = el.querySelector<HTMLElement>(activeSelector);
            if (active) {
                const box = el.getBoundingClientRect();
                const tab = active.getBoundingClientRect();
                if (tab.left < box.left) el.scrollLeft -= box.left - tab.left + 8;
                else if (tab.right > box.right) el.scrollLeft += tab.right - box.right + 8;
            }
            check();
        };

        const sizes = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(check);
        sizes?.observe(el);
        const choices = typeof MutationObserver === 'undefined' ? null : new MutationObserver(reveal);
        choices?.observe(el, {
            subtree: true,
            attributes: true,
            attributeFilter: ['data-state', 'aria-current', 'aria-pressed'],
        });
        el.addEventListener('scroll', check, { passive: true });
        reveal();

        return () => {
            sizes?.disconnect();
            choices?.disconnect();
            el.removeEventListener('scroll', check);
        };
    }, [activeSelector]);

    return [ref, more];
}
