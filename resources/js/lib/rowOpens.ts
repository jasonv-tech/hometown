import type React from 'react';

/**
 * A table row or a phone card that opens when clicked anywhere on it, unless the click landed on a link or control
 * inside the row (which does its own thing), carried a modifier (Cmd or Ctrl opens the inner link in a new tab, and
 * must not also navigate this one), or ended a text selection. More in docs/internal/audit/rowOpens.ts.md.
 */
export function rowOpens(open: () => void): { onClick: (event: React.MouseEvent) => void } {
    return {
        onClick: (event: React.MouseEvent) => {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            )
                return;
            const target = event.target as HTMLElement;
            if (
                target.closest(
                    'a, button, input, select, textarea, label, [role="menuitem"], [role="checkbox"], [role="switch"]',
                )
            )
                return;
            if (window.getSelection()?.toString()) return;
            open();
        },
    };
}
