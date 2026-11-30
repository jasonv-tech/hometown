import type { ReactElement } from 'react';
import React from 'react';
import { cn } from '@/lib/utils';

interface Props {
    values: number[];
    /** SVG width units (default 200). The component scales 100% horizontally via viewBox. */
    width?: number;
    /** SVG height units (default 40). */
    height?: number;
    /** Show the last-point dot (default true). */
    showDot?: boolean;
    className?: string;
}

/**
 * Sparkline, minimal SVG line chart that uses the active portal accent for color. Reads `--portal-accent` from the
 * document, automatically themes itself based on the current `[data-portal]` scope. For empty/insufficient data,
 * renders a muted placeholder bar so layout doesn't shift.
 */
export function BentoSparkline({ values, width = 200, height = 40, showDot = true, className }: Props): ReactElement {
    const gradId = React.useId();
    const last = values.at(-1);
    if (last === undefined || values.length < 2) {
        return <div className={cn('h-10 w-full rounded-md bg-muted/40', className)} />;
    }
    const max = Math.max(...values, 1);
    const min = Math.min(...values, 0);
    const range = max - min || 1;
    const points = values
        .map((v, i) => {
            const x = (i / (values.length - 1)) * width;
            const y = height - ((v - min) / range) * (height - 4) - 2;
            return `${String(x)},${String(y)}`;
        })
        .join(' ');
    const lastX = width;
    const lastY = height - ((last - min) / range) * (height - 4) - 2;
    return (
        <svg
            viewBox={`0 0 ${String(width)} ${String(height)}`}
            preserveAspectRatio="none"
            className={cn('h-10 w-full', className)}
        >
            <defs>
                <linearGradient id={gradId} x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="var(--portal-accent)" stopOpacity="0.18" />
                    <stop offset="100%" stopColor="var(--portal-accent)" stopOpacity="0" />
                </linearGradient>
            </defs>
            <polygon
                points={`0,${String(height)} ${points} ${String(width)},${String(height)}`}
                fill={`url(#${gradId})`}
            />
            <polyline
                points={points}
                fill="none"
                stroke="var(--portal-accent)"
                strokeWidth={1.5}
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            {showDot ? <circle cx={lastX} cy={lastY} r={2.5} fill="var(--portal-accent)" /> : null}
        </svg>
    );
}
