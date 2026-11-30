import type { ReactElement } from 'react';
import React from 'react';
import { cn } from '@/lib/utils';

interface Props {
    children: React.ReactNode;
    /** Number of columns at xl breakpoint. Default 12, true bento layout. */
    cols?: 6 | 12;
    /** Gap rhythm. Default `dense` matches the 2026 dashboard density (12/16px). */
    gap?: 'dense' | 'comfortable';
    className?: string;
}

const colClass: Record<number, string> = { 6: 'grid-cols-6', 12: 'grid-cols-12' };
const gapClass: Record<NonNullable<Props['gap']>, string> = {
    dense: 'gap-3 sm:gap-4',
    comfortable: 'gap-4 sm:gap-5',
};

/**
 * BentoGrid, the canonical 12-col asymmetric layout for dashboards. Its tiles arrive one after another on mount
 * (.stagger in app.css). Pair with BentoTile to express span/row.
 */
export function BentoGrid({ children, cols = 12, gap = 'dense', className }: Props): ReactElement {
    return (
        <div
            // grid-flow-dense backfills small tiles into earlier gaps so the bento doesn't leave holes
            // when a tile is missing or its xl span doesn't reach the row's end.
            className={cn('grid grid-flow-dense auto-rows-min', colClass[cols], gapClass[gap], className)}
        >
            {children}
        </div>
    );
}
