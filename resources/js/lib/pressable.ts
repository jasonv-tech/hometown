import type { KeyboardEvent } from 'react';

interface Pressable {
    role: 'button';
    tabIndex: 0;
    onClick: () => void;
    onKeyDown: (event: KeyboardEvent) => void;
}

/**
 * A card that opens on a click and on Enter or Space, for a card that holds buttons of its own and so cannot be a
 * button itself.
 */
export function pressable(open: () => void): Pressable {
    return {
        role: 'button',
        tabIndex: 0,
        onClick: open,
        onKeyDown: (event: KeyboardEvent) => {
            if (event.target !== event.currentTarget || (event.key !== 'Enter' && event.key !== ' ')) return;
            event.preventDefault();
            open();
        },
    };
}
