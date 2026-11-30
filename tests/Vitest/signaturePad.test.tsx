import { useState } from 'react';
import { describe, it, expect, vi, beforeAll, afterEach, type Mock } from 'vitest';
import { render, screen, fireEvent, cleanup, act } from '@testing-library/react';
import { SignaturePad } from '@/components/ui/SignaturePad';

// jsdom draws nothing. The canvas below records what the pad asks it to do:
// every stroke and name leaves "ink" in the pixel buffer that cropToInk reads,
// and toDataURL returns a fixed image.
let inked = false;
const context = {
    scale: vi.fn(),
    beginPath: vi.fn(),
    moveTo: vi.fn(),
    quadraticCurveTo: vi.fn(),
    lineTo: vi.fn(),
    stroke: vi.fn(() => {
        inked = true;
    }),
    fillText: vi.fn(() => {
        inked = true;
    }),
    measureText: vi.fn((text: string) => ({ width: text.length * 20 })),
    drawImage: vi.fn(),
    getImageData: vi.fn((...[, , w = 0, h = 0]: number[]) => {
        const data = new Uint8ClampedArray(w * h * 4);
        if (inked) data[((h >> 1) * w + (w >> 1)) * 4 + 3] = 255;
        inked = false;
        return { data };
    }),
};

/** Every image the pad saved. */
let savedImages: Mock<() => string>;

beforeAll(() => {
    class FakeResizeObserver {
        private readonly callback: ResizeObserverCallback;
        constructor(callback: ResizeObserverCallback) {
            this.callback = callback;
        }
        observe() {
            this.callback([{ contentRect: { width: 400 } } as ResizeObserverEntry], this);
        }
        disconnect = vi.fn();
        unobserve = vi.fn();
    }
    vi.stubGlobal('ResizeObserver', FakeResizeObserver);
    HTMLCanvasElement.prototype.getContext = vi.fn(() => context) as unknown as HTMLCanvasElement['getContext'];
    const toDataURL = vi.fn(() => 'data:image/png;base64,INK');
    HTMLCanvasElement.prototype.toDataURL = toDataURL;
    savedImages = toDataURL;
    HTMLCanvasElement.prototype.setPointerCapture = vi.fn();
});

afterEach(cleanup);

function Harness({ name = 'Maria Lopez', error = null }: { name?: string; error?: string | null }) {
    const [image, setImage] = useState('');
    return (
        <>
            <SignaturePad name={name} onChange={setImage} error={error} />
            <output data-testid="image">{image}</output>
        </>
    );
}

const image = () => screen.getByTestId('image').textContent;

/** The box the signature is drawn in, by the name it gives itself. */
function signatureBox(): HTMLElement {
    return screen.getByLabelText(/^(Signature box|Your signature)/);
}

function draw(canvas: HTMLElement, length: number) {
    canvas.getBoundingClientRect = () => ({
        left: 0,
        top: 0,
        width: 400,
        height: 180,
        right: 400,
        bottom: 180,
        x: 0,
        y: 0,
        toJSON: () => ({}),
    });
    fireEvent.pointerDown(canvas, { clientX: 20, clientY: 100, pointerId: 1 });
    for (let x = 20; x <= 20 + length; x += 10)
        fireEvent.pointerMove(canvas, { clientX: x, clientY: 100, pointerId: 1 });
    fireEvent.pointerUp(canvas, { pointerId: 1 });
}

describe('the signature pad', () => {
    it('gives nothing until something is signed', () => {
        render(<Harness />);

        expect(image()).toBe('');
    });

    it('signs with the name when the customer chooses Type', () => {
        render(<Harness />);

        fireEvent.click(screen.getByRole('button', { name: 'Type' }));

        expect(image()).toBe('data:image/png;base64,INK');
        expect(screen.getByText('Your name above is your signature.')).toBeTruthy();
    });

    it('has no signature to give when Type has no name', () => {
        render(<Harness name="  " />);

        fireEvent.click(screen.getByRole('button', { name: 'Type' }));

        expect(image()).toBe('');
    });

    it('takes a drawn signature, and Clear takes it back', () => {
        render(<Harness />);
        const canvas = signatureBox();

        act(() => {
            draw(canvas, 120);
        });
        expect(image()).toBe('data:image/png;base64,INK');

        context.stroke.mockClear();
        fireEvent.click(screen.getByRole('button', { name: 'Clear' }));
        expect(image()).toBe('');
        expect(context.stroke, 'Clear left the old signature in the box').not.toHaveBeenCalled();
    });

    it('keeps a short stroke once there is a signature: the cross of a t, an accent', () => {
        render(<Harness />);
        const canvas = signatureBox();
        act(() => {
            draw(canvas, 120);
        });
        const saved = savedImages.mock.calls.length;

        act(() => {
            draw(canvas, 20);
        });

        expect(savedImages.mock.calls.length, 'the short stroke was left out of the signature').toBe(saved + 1);
    });

    it('ignores a short mark from a finger that meant to scroll', () => {
        render(<Harness />);

        act(() => {
            draw(signatureBox(), 20);
        });

        expect(image()).toBe('');
    });

    it('shows the error in place of the hint and marks the box', () => {
        render(<Harness error="Add your signature before you approve." />);

        expect(screen.getByText('Add your signature before you approve.')).toBeTruthy();
        expect(signatureBox().className).toContain('border-destructive');
    });
});
