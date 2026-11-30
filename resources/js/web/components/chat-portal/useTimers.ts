import { useCallback, useEffect, useRef } from 'react';

/** setTimeout for a component: every pending call is dropped when it unmounts. */
export function useTimers(): (run: () => void, ms: number) => void {
    const pendingRef = useRef(new Set<ReturnType<typeof setTimeout>>());

    useEffect(() => {
        const pending = pendingRef.current;
        return () => {
            pending.forEach(clearTimeout);
            pending.clear();
        };
    }, []);

    return useCallback((run: () => void, ms: number) => {
        const id = setTimeout(() => {
            pendingRef.current.delete(id);
            run();
        }, ms);
        pendingRef.current.add(id);
    }, []);
}
