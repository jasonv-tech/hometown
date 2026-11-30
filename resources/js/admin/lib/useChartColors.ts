import * as React from 'react';

export interface PanelChartColors {
    fg: string;
    fgMuted: string;
    fgSubtle: string;
    border: string;
    borderSoft: string;
    surface: string;
    primary: string;
    primarySoft: string;
    success: string;
    warning: string;
    info: string;
    destructive: string;
}

function readColors(): PanelChartColors {
    const css = getComputedStyle(document.documentElement);
    // Tokens are "h s% l%" triplets; ECharts parses the comma form.
    const hsl = (varName: string, alpha?: number): string => {
        const [h, s, l] = css.getPropertyValue(varName).trim().split(/\s+/);
        if (!h || !s || !l) return alpha != null ? `rgba(148, 163, 184, ${String(alpha)})` : 'rgb(148, 163, 184)';
        return alpha != null ? `hsla(${h}, ${s}, ${l}, ${String(alpha)})` : `hsl(${h}, ${s}, ${l})`;
    };
    return {
        fg: hsl('--v2-fg'),
        fgMuted: hsl('--v2-fg-muted'),
        fgSubtle: hsl('--v2-fg-subtle'),
        border: hsl('--v2-border'),
        borderSoft: hsl('--v2-border', 0.4),
        surface: hsl('--v2-surface-1'),
        primary: hsl('--v2-primary'),
        primarySoft: hsl('--v2-primary', 0.55),
        success: hsl('--v2-success'),
        warning: hsl('--v2-warning'),
        info: hsl('--v2-info'),
        destructive: hsl('--v2-destructive'),
    };
}

const themeOf = (): string =>
    `${document.documentElement.className}|${document.documentElement.dataset['theme'] ?? ''}`;

function onThemeChange(change: () => void): () => void {
    const observer = new MutationObserver(change);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });
    return () => {
        observer.disconnect();
    };
}

const byTheme = new Map<string, PanelChartColors>();

function colorsFor(theme: string): PanelChartColors {
    const known = byTheme.get(theme);
    if (known) return known;
    const colors = readColors();
    byTheme.set(theme, colors);
    return colors;
}

/**
 * The panel's colors as values ECharts can read, read again whenever the theme
 * on <html> changes so the charts follow a switch to dark mode without a reload.
 */
export function useChartColors(): PanelChartColors {
    return colorsFor(React.useSyncExternalStore(onThemeChange, themeOf, themeOf));
}
