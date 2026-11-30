/**
 * Draw the eye to the field a setup-progress / deep-link CTA pointed at: focus it, scroll it into view, and pulse a
 * colored ring (the `.field-highlight` class in app.css) so "what's missing" is unmistakable. Returns a cleanup that
 * removes the ring, use it as a React effect's return value. No-op when there is no target element.
 */
export function highlightField(el: HTMLElement | null): (() => void) | undefined {
    if (!el) return undefined;
    el.focus({ preventScroll: true });
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    el.classList.add('field-highlight');
    const timer = window.setTimeout(() => {
        el.classList.remove('field-highlight');
    }, 3600);
    return () => {
        window.clearTimeout(timer);
        el.classList.remove('field-highlight');
    };
}
