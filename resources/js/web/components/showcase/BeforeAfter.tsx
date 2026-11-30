import type { ReactElement } from 'react';
import React, { useCallback, useId, useRef, useState } from 'react';

/**
 * Drag the seam to wipe between the two photos. Two images side by side make you compare them. More in
 * docs/internal/audit/BeforeAfter.tsx.md.
 */
interface Wipe {
    frameRef: React.RefObject<HTMLDivElement>;
    pct: number;
    onKeyDown: (e: React.KeyboardEvent) => void;
    drag: {
        onPointerDown: (e: React.PointerEvent) => void;
        onPointerMove: (e: React.PointerEvent) => void;
        onPointerUp: (e: React.PointerEvent) => void;
        onPointerCancel: (e: React.PointerEvent) => void;
    };
}

/** Where the seam is, moved by a drag across the frame or by the arrow keys on the handle. */
function useWipe(): Wipe {
    const [pct, setPct] = useState(50);
    const [dragging, setDragging] = useState(false);
    const frameRef = useRef<HTMLDivElement>(null);

    const moveTo = useCallback((clientX: number) => {
        const box = frameRef.current?.getBoundingClientRect();
        if (!box || box.width === 0) return;
        const next = ((clientX - box.left) / box.width) * 100;
        setPct(Math.min(100, Math.max(0, next)));
    }, []);

    const onPointerDown = (e: React.PointerEvent): void => {
        // Move first. Capture is an optimisation that keeps a fast drag tracking outside the frame, and it throws on a
        // pointer id the browser does not consider active; one throw must not take the move with it.
        setDragging(true);
        moveTo(e.clientX);
        try {
            (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
        } catch {
            // Without capture the drag still works inside the frame, which is where
            // it happens anyway.
        }
    };

    const onPointerMove = (e: React.PointerEvent): void => {
        if (dragging) moveTo(e.clientX);
    };

    const stop = (e: React.PointerEvent): void => {
        try {
            (e.currentTarget as HTMLElement).releasePointerCapture(e.pointerId);
        } catch {
            // Never captured, or already released. Either way the drag is over.
        }
        setDragging(false);
    };

    const onKeyDown = (e: React.KeyboardEvent): void => {
        const step = e.shiftKey ? 10 : 2;
        const moves: Record<string, number> = {
            ArrowLeft: -step,
            ArrowRight: step,
            Home: -100,
            End: 100,
        };
        const delta = moves[e.key];
        if (delta === undefined) return;
        e.preventDefault();
        setPct((p) => Math.min(100, Math.max(0, p + delta)));
    };

    return {
        frameRef,
        pct,
        onKeyDown,
        drag: { onPointerDown, onPointerMove, onPointerUp: stop, onPointerCancel: stop },
    };
}

function Seam({ pct, onKeyDown }: { pct: number; onKeyDown: (e: React.KeyboardEvent) => void }): ReactElement {
    const labelId = useId();
    return (
        <>
            <div
                className="pointer-events-none absolute inset-y-0 w-0.5 bg-white/90 shadow-[0_0_12px_rgba(0,0,0,0.45)]"
                style={{ left: `${String(pct)}%` }}
                aria-hidden="true"
            />
            <span id={labelId} className="sr-only">
                Drag to compare before and after
            </span>
            <div
                role="slider"
                tabIndex={0}
                aria-labelledby={labelId}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={Math.round(pct)}
                aria-valuetext={`${String(Math.round(pct))}% before`}
                onKeyDown={onKeyDown}
                style={{ left: `${String(pct)}%` }}
                className="absolute top-1/2 grid h-10 w-10 -translate-x-1/2 -translate-y-1/2 cursor-ew-resize place-items-center rounded-full border-2 border-white bg-white transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                <svg viewBox="0 0 24 24" className="h-4 w-4 fill-white" aria-hidden="true">
                    <path d="M9 6 4 12l5 6zM15 6l5 6-5 6z" />
                </svg>
            </div>
        </>
    );
}

export function BeforeAfter({ before, after, alt }: { before: string; after: string; alt: string }): ReactElement {
    const { frameRef, pct, onKeyDown, drag } = useWipe();
    return (
        <div
            ref={frameRef}
            {...drag}
            className="relative aspect-[4/3] w-full touch-none overflow-hidden rounded-t-2xl bg-muted select-none"
        >
            {/* The finished work sits underneath: it is what the page is about, and
            it is what remains when the seam is dragged all the way over. */}
            <img
                src={after}
                alt={`${alt}, after`}
                loading="lazy"
                draggable={false}
                className="absolute inset-0 h-full w-full object-cover"
            />

            <div
                className="absolute inset-0 overflow-hidden"
                style={{ clipPath: `inset(0 ${String(100 - pct)}% 0 0)` }}
            >
                <img
                    src={before}
                    alt={`${alt}, before`}
                    loading="lazy"
                    draggable={false}
                    className="absolute inset-0 h-full w-full object-cover"
                />
            </div>

            <span className="pointer-events-none absolute top-3 left-3 rounded-full bg-black/65 px-2.5 py-1 text-[11px] font-semibold tracking-wider text-white uppercase">
                Before
            </span>
            <span className="pointer-events-none absolute top-3 right-3 rounded-full bg-black/65 px-2.5 py-1 text-[11px] font-semibold tracking-wider text-white uppercase">
                After
            </span>
            {/* The seam. A real slider, not a decorated div. */}
            <Seam pct={pct} onKeyDown={onKeyDown} />
        </div>
    );
}
