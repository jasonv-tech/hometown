import { describe, it, expect } from 'vitest';
import { brandInitials, brandStyle } from '@/lib/brandColor';

// A pro's dark green initials could not be read on the dark portal . Contrast is measured here on its own, as WCAG
// defines it.
type Rgb = [number, number, number];

const byte = (hex: string, at: number): number => parseInt(hex.slice(at, at + 2), 16);

function channels(hex: string): Rgb {
    return [byte(hex, 1), byte(hex, 3), byte(hex, 5)];
}

function over(card: Rgb, color: string): Rgb {
    const alpha = 0x22 / 255;
    const [r, g, b] = channels(color);
    const mix = (fg: number, bg: number): number => bg + (fg - bg) * alpha;
    return [mix(r, card[0]), mix(g, card[1]), mix(b, card[2])];
}

function linear(v: number): number {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
}

function luminance([r, g, b]: Rgb): number {
    return 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b);
}

function contrast(a: Rgb, b: Rgb): number {
    const hi = Math.max(luminance(a), luminance(b));
    const lo = Math.min(luminance(a), luminance(b));
    return (hi + 0.05) / (lo + 0.05);
}

const LIGHT_CARD: Rgb = [255, 255, 255];
const DARK_CARD: Rgb = [20, 20, 22];

describe('the initials on a pro’s avatar', () => {
    it.each(['#1d6f42', '#f5c518', '#0a2342', '#e11d48'])('read at 4.5:1 on both themes for %s', (color) => {
        const initials = brandInitials(color);

        expect(contrast(channels(initials?.light ?? ''), over(LIGHT_CARD, color))).toBeGreaterThanOrEqual(4.5);
        expect(contrast(channels(initials?.dark ?? ''), over(DARK_CARD, color))).toBeGreaterThanOrEqual(4.5);
        expect(initials?.tint).toBe(`${color}22`);
    });

    it('keeps a color that already reads', () => {
        expect(brandInitials('#1d6f42')?.light).toBe('#1d6f42');
    });

    it('leaves a missing or malformed color to the portal', () => {
        expect(brandInitials(null)).toBeUndefined();
        expect(brandInitials('green')).toBeUndefined();
    });
});

describe('the pro’s color on the pages their customers open', () => {
    it('is used as it is on a light page when white text reads on it', () => {
        document.documentElement.classList.remove('dark');

        expect(brandStyle('#1d6f42')).toMatchObject({ '--primary': '#1d6f42', '--primary-foreground': '#ffffff' });
        expect(brandStyle('#f5c518')).toBeUndefined();
    });

    it('is lifted on a dark page until dark text reads on it', () => {
        document.documentElement.classList.add('dark');
        const style = brandStyle('#1d6f42') as Record<string, string>;
        document.documentElement.classList.remove('dark');

        expect(style['--primary-foreground']).toBe('#0a0a0b');
        expect(contrast(channels(style['--primary'] ?? ''), [10, 10, 11])).toBeGreaterThanOrEqual(4.5);
    });
});
