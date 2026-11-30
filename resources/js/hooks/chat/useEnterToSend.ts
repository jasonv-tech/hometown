import { useCallback, type KeyboardEvent } from 'react';

/** Enter sends; Shift+Enter starts a new line. */
export function useEnterToSend(send: () => Promise<void>): (e: KeyboardEvent) => void {
    return useCallback(
        (e: KeyboardEvent) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                void send();
            }
        },
        [send],
    );
}
