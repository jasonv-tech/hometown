import type { ReactElement } from 'react';
import React from 'react';
import { BentoTile } from '@/components/shared/bento';
import { IconChevronRight } from '@/components/icons';

interface Props {
    label: string;
    value: React.ReactNode;
    /** The cell of a KpiStrip shows them as a small chip; the standalone tile stays plain. */
    tone?: 'accent' | 'success' | 'warning' | 'info' | 'danger' | 'neutral';
    icon?: React.ReactNode;
    empty: boolean;
    emptyText: string;
    /** What the number means once it is not zero. */
    detail: string;
    /** Where the number leads once there is something to see. */
    href?: string;
    /** One cell of KpiStrip, framed with its neighbours, instead of a tile of its own. */
    cell?: boolean;
}

/**
 * KpiCard: a number, one line on what it means, and where it leads. Every card
 * has the same parts, zero or not; the page's own buttons do the asking, so a
 * card at zero does not repeat them.
 */
const CHIP: Record<NonNullable<Props['tone']>, string> = {
    accent: 'bg-primary/20 text-foreground',
    success: 'bg-emerald-500/12 text-emerald-700',
    warning: 'bg-amber-500/15 text-amber-700',
    info: 'bg-sky-500/12 text-sky-700',
    danger: 'bg-red-500/12 text-red-700',
    neutral: 'bg-muted text-muted-foreground',
};

export function KpiCard({ label, value, tone = 'neutral', icon, empty, emptyText, detail, href, cell = false }: Props): ReactElement {
    const chip =
        cell && icon !== undefined ? (
            <span
                className={`absolute top-5 right-5 hidden size-8 items-center justify-center rounded-full sm:inline-flex [&_svg]:size-4 ${empty ? CHIP.neutral : CHIP[tone]}`}
                aria-hidden
            >
                {icon}
            </span>
        ) : null;
    const body = (
        <>
            {chip}
            {/* The same parts, in the same places, as every KPI tile in both portals (KpiStatCard): flat, no icon. */}
            <p
                className="line-clamp-2 text-[13px] leading-snug font-medium text-muted-foreground sm:line-clamp-1"
                title={label}
            >
                {label}
            </p>
            <div className="num-tabular mt-2 font-display text-2xl font-semibold tracking-[-0.02em] text-foreground sm:text-[28px] sm:leading-9">
                {value}
            </div>
            {/* Two lines on a phone, where one cut "Every past job is marked done" short; one from sm up. */}
            <p className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
                <span className="line-clamp-2 sm:line-clamp-1">{empty ? emptyText : detail}</span>
                {!empty && href && (
                    <IconChevronRight
                        size={14}
                        stroke={1.75}
                        className="ml-auto shrink-0 opacity-60 transition-[opacity,transform] duration-200 group-hover:opacity-100"
                        aria-hidden
                    />
                )}
            </p>
        </>
    );

    if (cell) {
        const cellClass = 'group relative flex flex-col bg-card p-4 transition-colors duration-200 sm:p-5 sm:pr-16';
        return !empty && href ? (
            <a href={href} className={`${cellClass} hover:bg-muted/50`}>
                {body}
            </a>
        ) : (
            <div className={cellClass}>{body}</div>
        );
    }
    return (
        <BentoTile col={{ base: 6, md: 6, lg: 3, xl: 3 }} href={!empty && href ? href : undefined} className="group">
            {body}
        </BentoTile>
    );
}

/** The day's figures in one frame split by hairlines: they read as one summary, not four loose tiles. */
export function KpiStrip({ children }: { children: React.ReactNode }): ReactElement {
    return (
        <BentoTile col={{ base: 12 }} className="p-0">
            <div className="grid grid-cols-2 gap-px bg-border lg:grid-cols-4">{children}</div>
        </BentoTile>
    );
}
