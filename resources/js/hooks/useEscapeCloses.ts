import { useEffect } from 'react';

/** Escape closes the panel while it is open, as the overlay's close button does. */
export function useEscapeCloses(onClose: () => void): void {
    useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handler);
        return () => {
            document.removeEventListener('keydown', handler);
        };
    }, [onClose]);
}
