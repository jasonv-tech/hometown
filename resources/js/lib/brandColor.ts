import type { CSSProperties } from 'react';

type Rgb = [number, number, number];

const byte = (hex: string, at: number): number => parseInt(hex.slice(at, at + 2), 16);

function rgb(hex: string): Rgb {
    return [byte(hex, 1), byte(hex, 3), byte(hex, 5)];
}

function linear(v: number): number {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
}

function luminance([r, g, b]: Rgb): number {
    return 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b);
}

function contrast(a: Rgb, b: Rgb): number {
    const la = luminance(a);
    const lb = luminance(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

function hex([r, g, b]: Rgb): string {
    return `#${[r, g, b].map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')}`;
}

const WHITE: Rgb = [255, 255, 255];
const BLACK: Rgb = [0, 0, 0];
const NEAR_BLACK: Rgb = [10, 10, 11];
// The portal's card in the dark theme (--card in app.css).
const DARK_CARD: Rgb = [20, 20, 22];
// The avatar's tint: the pro's color at 0x22 over the card.
const TINT = 0x22 / 255;

function isHex(color: string | null | undefined): color is string {
    return !!color && /^#[0-9a-f]{6}$/i.test(color);
}

function mix(from: Rgb, to: Rgb, t: number): Rgb {
    const step = (a: number, b: number): number => a + (b - a) * t;
    return [step(from[0], to[0]), step(from[1], to[1]), step(from[2], to[2])];
}

/** Moves a color toward `target` only as far as it takes to read at 4.5:1 on `background`. */
function readable(base: Rgb, target: Rgb, background: Rgb): Rgb {
    for (let t = 0; t <= 1; t += 0.05) {
        const moved = mix(base, target, t);
        if (contrast(moved, background) >= 4.5) return moved;
    }
    return target;
}

/**
 * A pro's color on the buttons, the avatar and the focus ring of the pages their customers open. On a light page it is
 * used as it is when white text on it reads at 4.5:1. On a dark page it is lifted toward white until the dark text on
 * it reads at 4.5:1, so the page keeps the pro's color instead of switching to the house color.
 */
export function brandStyle(color: string | null | undefined): CSSProperties | undefined {
    if (!isHex(color)) return undefined;
    const base = rgb(color);

    if (!document.documentElement.classList.contains('dark')) {
        return contrast(base, WHITE) >= 4.5
            ? ({ '--primary': color, '--ring': color, '--primary-foreground': '#ffffff' } as CSSProperties)
            : undefined;
    }

    const lifted = hex(readable(base, WHITE, NEAR_BLACK));
    return { '--primary': lifted, '--ring': lifted, '--primary-foreground': '#0a0a0b' } as CSSProperties;
}

/**
 * The initials on a pro's avatar, which sit on the pro's color at 13%: that tint, and the color of the text on it on a
 * light and on a dark page, each darkened or lifted only as far as it takes to read at 4.5:1. The initials were the
 * pro's color as it is, and a dark green could not be read on the dark portal.
 */
export function brandInitials(
    color: string | null | undefined,
): { tint: string; light: string; dark: string } | undefined {
    if (!isHex(color)) return undefined;
    const base = rgb(color);

    return {
        tint: `${color}22`,
        light: hex(readable(base, BLACK, mix(WHITE, base, TINT))),
        dark: hex(readable(base, WHITE, mix(DARK_CARD, base, TINT))),
    };
}
