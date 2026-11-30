import type { ReactElement } from 'react';
import React from 'react';
import { cn } from '@/lib/utils';

type ColSize = 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12;
type RowSize = 1 | 2 | 3;

export interface BentoTileProps {
    /** Column span at each breakpoint (12-col grid). */
    col?: { base?: ColSize; md?: ColSize; lg?: ColSize; xl?: ColSize };
    /** Row span at xl breakpoint (default 1). */
    row?: { xl?: RowSize };
    /** Soft accent gradient overlay (used for "today/hero" tiles). */
    accent?: boolean;
    /** Special "alarm" treatment, rose gradient (outstanding invoices, overdue). */
    alarm?: boolean;
    /** Conic-gradient border for premium AI/highlight tiles. */
    highlight?: boolean;
    /** When true, the tile has hover-lift and pointer cursor. Required for `href`. */
    interactive?: boolean;
    /** If provided, renders the tile as an anchor and forces `interactive`. */
    href?: string | undefined;
    /** Pass-through className for one-off layout tweaks (use sparingly). */
    className?: string | undefined;
    /** An anchor another tile can link to ("#quick-start"). */
    id?: string;
    children: React.ReactNode;
}

const colMap: Record<string, string> = {
    '1': 'col-span-1',
    '2': 'col-span-2',
    '3': 'col-span-3',
    '4': 'col-span-4',
    '5': 'col-span-5',
    '6': 'col-span-6',
    '7': 'col-span-7',
    '8': 'col-span-8',
    '9': 'col-span-9',
    '10': 'col-span-10',
    '11': 'col-span-11',
    '12': 'col-span-12',
};
const colMd: Record<string, string> = {
    '1': 'md:col-span-1',
    '2': 'md:col-span-2',
    '3': 'md:col-span-3',
    '4': 'md:col-span-4',
    '5': 'md:col-span-5',
    '6': 'md:col-span-6',
    '7': 'md:col-span-7',
    '8': 'md:col-span-8',
    '9': 'md:col-span-9',
    '10': 'md:col-span-10',
    '11': 'md:col-span-11',
    '12': 'md:col-span-12',
};
const colLg: Record<string, string> = {
    '1': 'lg:col-span-1',
    '2': 'lg:col-span-2',
    '3': 'lg:col-span-3',
    '4': 'lg:col-span-4',
    '5': 'lg:col-span-5',
    '6': 'lg:col-span-6',
    '7': 'lg:col-span-7',
    '8': 'lg:col-span-8',
    '9': 'lg:col-span-9',
    '10': 'lg:col-span-10',
    '11': 'lg:col-span-11',
    '12': 'lg:col-span-12',
};
const colXl: Record<string, string> = {
    '1': 'xl:col-span-1',
    '2': 'xl:col-span-2',
    '3': 'xl:col-span-3',
    '4': 'xl:col-span-4',
    '5': 'xl:col-span-5',
    '6': 'xl:col-span-6',
    '7': 'xl:col-span-7',
    '8': 'xl:col-span-8',
    '9': 'xl:col-span-9',
    '10': 'xl:col-span-10',
    '11': 'xl:col-span-11',
    '12': 'xl:col-span-12',
};
const rowXl: Record<string, string> = {
    '1': 'xl:row-span-1',
    '2': 'xl:row-span-2',
    '3': 'xl:row-span-3',
};

/** The literal span classes for the tile's columns at each breakpoint and its rows at xl. */
function spanClasses(col: BentoTileProps['col'], row: BentoTileProps['row']): string {
    const spans: [ColSize | RowSize | undefined, Record<string, string>][] = [
        [col?.base, colMap],
        [col?.md, colMd],
        [col?.lg, colLg],
        [col?.xl, colXl],
        [row?.xl, rowXl],
    ];
    return spans
        .map(([size, map]) => (size ? map[String(size)] : undefined))
        .filter(Boolean)
        .join(' ');
}

/**
 * BentoTile, the universal premium card for the 2026 portal dashboards. Token-driven: pulls radius/shadow/padding from
 * `:root`. Set `data-portal="contractor"|"client"` on a parent (PageShell does this) to color the accent rail and hover
 * ring per portal. Padding default: `p-4`. More in docs/internal/audit/BentoTile.tsx.md.
 */
export function BentoTile({
    col,
    row,
    accent,
    alarm,
    highlight,
    interactive,
    href,
    className,
    id,
    children,
}: BentoTileProps): ReactElement {
    const isInteractive = interactive || !!href;
    const classes = cn(
        // A column, so an empty hint can take the height the row gives the tile.
        'bento-tile relative flex flex-col overflow-hidden p-4',
        accent && 'bento-tile--accent',
        alarm && 'border-destructive/30 bg-destructive/5',
        highlight && 'gradient-border',
        isInteractive && 'cursor-pointer',
        spanClasses(col, row),
        className,
    );
    // The lift on hover is .bento-tile[data-interactive] in app.css.
    if (href) {
        return (
            <a id={id} href={href} data-interactive className={classes}>
                {children}
            </a>
        );
    }
    return (
        <div id={id} data-interactive={isInteractive ? '' : undefined} className={classes}>
            {children}
        </div>
    );
}
