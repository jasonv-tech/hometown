import type React from 'react';
import { useEffect, useRef, useState, type ReactElement } from 'react';

interface StatCounterProps {
    value: number;
    label: string;
    prefix?: string;
    suffix?: string;
    decimals?: number;
    duration?: number;
}

const prefersStill = (): boolean =>
    typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** True once the element has been on screen. */
function useSeenOnce(nodeRef: React.RefObject<HTMLDivElement>): boolean {
    const [seen, setSeen] = useState(false);
    useEffect(() => {
        const node = nodeRef.current;
        if (!node) return undefined;
        const obs = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    obs.disconnect();
                    setSeen(true);
                }
            },
            { threshold: 0.4 },
        );
        obs.observe(node);
        return () => {
            obs.disconnect();
        };
    }, [nodeRef]);
    return seen;
}

export function StatCounter({
    value,
    label,
    prefix = '',
    suffix = '',
    decimals = 0,
    duration = 1400,
}: StatCounterProps): ReactElement {
    const nodeRef = useRef<HTMLDivElement>(null);
    // Someone who asked for less motion gets the figure at once.
    const [still] = useState(prefersStill);
    const [current, setCurrent] = useState(still ? value : 0);
    const seen = useSeenOnce(nodeRef);

    // Counts up once the figure is on screen, easing out over the duration.
    useEffect(() => {
        if (!seen || still) return undefined;
        const start = performance.now();
        let frame = 0;
        const tick = (now: number): void => {
            const t = Math.min(1, (now - start) / duration);
            setCurrent(value * (1 - Math.pow(1 - t, 3)));
            if (t < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
        return () => {
            cancelAnimationFrame(frame);
        };
    }, [seen, still, value, duration]);

    return (
        <div ref={nodeRef} className="flex flex-col gap-2">
            <span className="text-4xl font-semibold tracking-tight text-foreground tabular-nums sm:text-5xl">
                {prefix}
                {(still ? value : current).toFixed(decimals)}
                {suffix}
            </span>
            <span className="text-sm font-medium text-muted-foreground">{label}</span>
        </div>
    );
}
