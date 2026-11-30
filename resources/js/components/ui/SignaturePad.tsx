import React, { useCallback, useEffect, useId, useRef, useState, type ReactElement, type RefObject } from 'react';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';

interface SignaturePadProps {
    /** The signer's full name. "Type" signs with it, set in script. */
    name: string;
    /** A PNG data URI of the signature, or '' while there is none. */
    onChange: (image: string) => void;
    /** Shown under the box, which turns red, in place of the hint. */
    error?: string | null;
    className?: string;
}

type SignMode = 'draw' | 'type';

interface Point {
    x: number;
    y: number;
}

const HEIGHT = 180;
const SCRIPT_FONT = '"Brush Script MT", "Segoe Script", "Snell Roundhand", cursive';
// The saved image is always dark ink on a transparent background, so a
// signature drawn in dark mode still shows on the approved quote.
const SAVED_INK = '#0f172a';
// A tap or a finger that meant to scroll leaves a short mark; a signature has
// more ink than that. Counted over the whole signature, so the cross of a t or
// an accent stays in it.
const MIN_INK = 40;

/** Each point and the one after it. */
function pairs(pts: Point[]): [Point, Point][] {
    return pts.flatMap((p, i) => {
        const next = pts[i + 1];
        return next ? [[p, next] as [Point, Point]] : [];
    });
}

/** A smooth line through the points: each middle point bends the curve toward it. */
function drawStroke(ctx: CanvasRenderingContext2D, pts: Point[]): void {
    const first = pts[0];
    const last = pts.at(-1);
    if (!first || !last || pts.length < 2) return;
    ctx.beginPath();
    ctx.moveTo(first.x, first.y);
    pairs(pts.slice(1)).forEach(([p, next]) => {
        ctx.quadraticCurveTo(p.x, p.y, (p.x + next.x) / 2, (p.y + next.y) / 2);
    });
    ctx.lineTo(last.x, last.y);
    ctx.stroke();
}

function strokeLength(pts: Point[]): number {
    return pairs(pts).reduce((length, [a, b]) => length + Math.hypot(b.x - a.x, b.y - a.y), 0);
}

/** The name in script, as large as fits: a long name shrinks instead of running off the box. */
function drawName(ctx: CanvasRenderingContext2D, name: string, width: number) {
    let size = 48;
    ctx.font = `${String(size)}px ${SCRIPT_FONT}`;
    const room = width - 32;
    const measured = ctx.measureText(name).width;
    if (measured > room) {
        size = Math.max(12, Math.floor((size * room) / measured));
        ctx.font = `${String(size)}px ${SCRIPT_FONT}`;
    }
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(name, width / 2, HEIGHT / 2);
}

interface Signature {
    mode: SignMode;
    strokes: Point[][];
    name: string;
}

/** Paints the signature at the canvas size, in the given ink. */
function paint(canvas: HTMLCanvasElement, width: number, ink: string, { mode, strokes, name }: Signature): void {
    const dpr = window.devicePixelRatio || 1;
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(HEIGHT * dpr);
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.scale(dpr, dpr);
    ctx.strokeStyle = ink;
    ctx.fillStyle = ink;
    ctx.lineWidth = 2.5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    if (mode === 'type') {
        if (name) drawName(ctx, name, width);
    } else {
        strokes.forEach((stroke) => {
            drawStroke(ctx, stroke);
        });
    }
}

/** The smallest box around every pixel that is not transparent; null on a blank canvas. */
function inkBounds(pixels: Uint8ClampedArray, width: number, height: number) {
    let top = height;
    let left = width;
    let right = -1;
    let bottom = -1;
    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            if (!pixels[(y * width + x) * 4 + 3]) continue;
            left = Math.min(left, x);
            right = Math.max(right, x);
            top = Math.min(top, y);
            bottom = Math.max(bottom, y);
        }
    }
    return right < 0 ? null : { top, left, right, bottom };
}

/**
 * Trims the blank margin around the ink, so the saved image shows at a
 * readable size wherever it is displayed.
 */
function cropToInk(source: HTMLCanvasElement): HTMLCanvasElement {
    const ctx = source.getContext('2d');
    if (!ctx) return source;
    const { width, height } = source;
    const bounds = inkBounds(ctx.getImageData(0, 0, width, height).data, width, height);
    if (!bounds) return source;
    let { top, left, right, bottom } = bounds;

    const pad = Math.round(8 * (window.devicePixelRatio || 1));
    left = Math.max(0, left - pad);
    top = Math.max(0, top - pad);
    right = Math.min(width - 1, right + pad);
    bottom = Math.min(height - 1, bottom + pad);

    const cropped = document.createElement('canvas');
    cropped.width = right - left + 1;
    cropped.height = bottom - top + 1;
    cropped
        .getContext('2d')
        ?.drawImage(source, left, top, cropped.width, cropped.height, 0, 0, cropped.width, cropped.height);
    return cropped;
}

function hintFor(mode: SignMode, signed: boolean, typedName: string): string {
    if (mode === 'draw') {
        return signed
            ? 'Signature added.'
            : 'Draw your signature with your finger or mouse, or choose Type to sign with your name.';
    }
    return typedName ? 'Your name above is your signature.' : 'Enter your full name above to sign.';
}

const MODES: { value: SignMode; label: string }[] = [
    { value: 'draw', label: 'Draw' },
    { value: 'type', label: 'Type' },
];

function ModeSwitch({ mode, setMode }: { mode: SignMode; setMode: (mode: SignMode) => void }): ReactElement {
    return (
        <div className="inline-flex rounded-lg bg-muted p-0.5" role="group" aria-label="How to sign">
            {MODES.map(({ value, label }) => (
                <button
                    key={value}
                    type="button"
                    aria-pressed={mode === value}
                    onClick={() => {
                        setMode(value);
                    }}
                    className={cn(
                        'h-11 rounded-md px-4 text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring/50 sm:h-8 sm:px-3',
                        mode === value
                            ? 'bg-background text-foreground shadow-sm dark:bg-zinc-700'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {label}
                </button>
            ))}
        </div>
    );
}

/** Follows the box's width; only a change of width redraws, so a phone keyboard opening does not. */
function useWidth(canvasRef: RefObject<HTMLCanvasElement>): number {
    const [width, setWidth] = useState(0);
    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;
        const observer = new ResizeObserver(([entry]) => {
            if (entry) setWidth(Math.round(entry.contentRect.width));
        });
        observer.observe(canvas);
        return () => {
            observer.disconnect();
        };
    }, [canvasRef]);
    return width;
}

/** The drawing: strokes kept, the ink counted, the box repainted, and the saved image handed up. */
function useSignatureCanvas(mode: SignMode, typedName: string, onChange: (image: string) => void) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const strokesRef = useRef<Point[][]>([]);
    const inkRef = useRef(0);
    const drawingRef = useRef<Point[] | null>(null);
    const [hasStrokes, setHasStrokes] = useState(false);
    const width = useWidth(canvasRef);
    const signed = mode === 'draw' ? hasStrokes : typedName !== '';

    const repaint = useCallback(() => {
        const canvas = canvasRef.current;
        if (!canvas || width === 0) return;
        const ink = getComputedStyle(canvas).getPropertyValue('color') || SAVED_INK;
        paint(canvas, width, ink, { mode, strokes: strokesRef.current, name: typedName });
    }, [width, mode, typedName]);

    const emit = useCallback(() => {
        if (!signed || width === 0) {
            onChange('');
            return;
        }
        const saved = document.createElement('canvas');
        paint(saved, width, SAVED_INK, { mode, strokes: strokesRef.current, name: typedName });
        onChange(cropToInk(saved).toDataURL('image/png'));
    }, [signed, width, mode, typedName, onChange]);

    useEffect(repaint, [repaint]);
    useEffect(emit, [emit]);

    const point = (e: React.PointerEvent<HTMLCanvasElement>): Point => {
        const rect = e.currentTarget.getBoundingClientRect();
        return { x: e.clientX - rect.left, y: e.clientY - rect.top };
    };
    const handlers = {
        onPointerDown: (e: React.PointerEvent<HTMLCanvasElement>) => {
            if (mode !== 'draw') return;
            // jsdom has no pointer capture.
            if ('setPointerCapture' in e.currentTarget) e.currentTarget.setPointerCapture(e.pointerId);
            drawingRef.current = [point(e)];
        },
        onPointerMove: (e: React.PointerEvent<HTMLCanvasElement>) => {
            const stroke = drawingRef.current;
            if (!stroke) return;
            stroke.push(point(e));
            const ctx = e.currentTarget.getContext('2d');
            if (ctx) drawStroke(ctx, stroke.slice(-3));
        },
        onPointerUp: () => {
            const stroke = drawingRef.current;
            drawingRef.current = null;
            if (!stroke || stroke.length < 2) return;
            strokesRef.current = [...strokesRef.current, stroke];
            inkRef.current += strokeLength(stroke);
            if (inkRef.current < MIN_INK) return;
            if (hasStrokes) emit();
            else setHasStrokes(true);
        },
    };
    const clear = (): void => {
        strokesRef.current = [];
        inkRef.current = 0;
        setHasStrokes(false);
        repaint();
    };

    return { canvasRef, signed, handlers, clear };
}

/** Red when the signature is missing; it takes the pen only in Draw. */
function boxClass(invalid: boolean, drawing: boolean): string {
    return cn(
        'block w-full touch-none rounded-lg border border-dashed bg-transparent text-foreground dark:bg-input/30',
        invalid ? 'border-destructive' : 'border-muted-foreground/40',
        drawing ? 'cursor-crosshair' : 'pointer-events-none',
    );
}

function SignHere(): ReactElement {
    return (
        <div
            className="pointer-events-none absolute inset-x-6 bottom-10 flex items-end gap-2 text-muted-foreground"
            aria-hidden
        >
            <span className="text-lg leading-none">×</span>
            <span className="mb-1 flex-1 border-b border-muted-foreground/40" />
            <span className="text-xs">Sign here</span>
        </div>
    );
}

export function SignaturePad({ name, onChange, error, className }: SignaturePadProps): ReactElement {
    const [mode, setMode] = useState<SignMode>('draw');
    const hintId = useId();
    // Only "Type" depends on the name, so typing it does not redraw a drawing.
    const typedName = mode === 'type' ? name.trim() : '';
    const { canvasRef, signed, handlers, clear } = useSignatureCanvas(mode, typedName, onChange);
    const drawing = mode === 'draw';

    return (
        <div className={cn('space-y-2', className)}>
            <ModeSwitch mode={mode} setMode={setMode} />
            <div className="relative">
                <canvas
                    ref={canvasRef}
                    aria-label={typedName ? `Your signature: ${typedName}, in script.` : 'Signature box'}
                    aria-describedby={hintId}
                    className={boxClass(Boolean(error), drawing)}
                    style={{ height: HEIGHT }}
                    {...handlers}
                    onPointerCancel={handlers.onPointerUp}
                />
                {drawing && !signed && <SignHere />}
            </div>
            <div className="flex min-h-8 items-center justify-between gap-3">
                <p
                    id={hintId}
                    aria-live="polite"
                    className={cn('text-xs', error ? 'font-medium text-destructive' : 'text-muted-foreground')}
                >
                    {error || hintFor(mode, signed, typedName)}
                </p>
                {drawing && signed && (
                    <Button type="button" variant="ghost" size="sm" onClick={clear} className="-mr-3 h-11 sm:h-8">
                        Clear
                    </Button>
                )}
            </div>
        </div>
    );
}
