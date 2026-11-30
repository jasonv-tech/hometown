import { useSyncExternalStore } from 'react';

export interface ChartColors {
    primary: string;
    foreground: string;
    muted: string;
    border: string;
    card: string;
    series: string[];
}

const SERIES: [string, string][] = [
    ['--chart-1', '#171717'],
    ['--chart-2', '#10b981'],
    ['--chart-3', '#f59e0b'],
    ['--chart-4', '#06b6d4'],
    ['--chart-5', '#ef4444'],
];

/** Each token painted on a one-pixel canvas and read back as rgba. */
function readColors(): ChartColors {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 1;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const probe = document.createElement('span');
    probe.style.display = 'none';
    document.body.appendChild(probe);

    const read = (token: string, fallback: string): string => {
        probe.style.color = `var(${token}, ${fallback})`;
        const css = getComputedStyle(probe).color;
        if (!ctx) return css;
        ctx.clearRect(0, 0, 1, 1);
        ctx.fillStyle = fallback;
        ctx.fillStyle = css;
        ctx.fillRect(0, 0, 1, 1);
        const [r = 0, g = 0, b = 0, a = 255] = ctx.getImageData(0, 0, 1, 1).data;
        return `rgba(${String(r)}, ${String(g)}, ${String(b)}, ${(a / 255).toFixed(2)})`;
    };

    const colors: ChartColors = {
        // The portal's own accent (teal for pros), so a chart is in the colors of the page it sits on.
        primary: read('--portal-accent', read('--primary', '#E2B93B')),
        foreground: read('--foreground', '#0a0a0b'),
        muted: read('--muted-foreground', '#71717a'),
        border: read('--border', '#e4e4e7'),
        card: read('--card', '#ffffff'),
        series: SERIES.map(([token, fallback]) => read(token, fallback)),
    };
    probe.remove();
    return colors;
}

/** What decides the colors: the theme class on the page and the portal it belongs to. */
const themeOf = (): string => `${document.documentElement.className}|${document.body.dataset['portal'] ?? ''}`;

function onThemeChange(change: () => void): () => void {
    const observer = new MutationObserver(change);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    observer.observe(document.body, { attributes: true, attributeFilter: ['data-portal'] });
    return () => {
        observer.disconnect();
    };
}

const byTheme = new Map<string, ChartColors>();

function colorsFor(theme: string): ChartColors {
    const known = byTheme.get(theme);
    if (known) return known;
    const colors = readColors();
    byTheme.set(theme, colors);
    return colors;
}

/**
 * The portal's theme colors as values ECharts can draw with. The tokens can be oklch(), which ECharts does not read, so
 * each one is painted on a one-pixel canvas and read back as rgba. More in docs/internal/audit/useChartColors.ts.md.
 */
export function useChartColors(): ChartColors {
    return colorsFor(useSyncExternalStore(onThemeChange, themeOf, themeOf));
}
