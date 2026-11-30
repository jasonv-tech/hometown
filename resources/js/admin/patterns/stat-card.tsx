import type { ReactElement } from 'react';
import * as React from 'react';
import type { LucideIcon } from 'lucide-react';
import { Card } from '@/admin/ui/card';
import { cn } from '@/admin/lib/cn';

type Tone = 'neutral' | 'primary' | 'success' | 'warning' | 'destructive' | 'info';

/** The tone colors only the round chip at the figure's corner; the figure stays ink. */
const toneChip: Record<Tone, string> = {
    neutral: 'bg-[hsl(var(--v2-surface-2))] text-[hsl(var(--v2-fg-muted))]',
    primary: 'bg-[hsl(var(--v2-primary-soft))] text-[hsl(var(--v2-fg))]',
    success: 'bg-[hsl(var(--v2-success-soft))] text-[hsl(var(--v2-success-fg))]',
    warning: 'bg-[hsl(var(--v2-warning-soft))] text-[hsl(var(--v2-warning-fg))]',
    destructive: 'bg-[hsl(var(--v2-destructive-soft))] text-[hsl(var(--v2-destructive-fg))]',
    info: 'bg-[hsl(var(--v2-info-soft))] text-[hsl(var(--v2-info-fg))]',
};

export interface StatCardProps {
    label: string;
    value: React.ReactNode;
    icon?: LucideIcon | React.ComponentType<{ className?: string | undefined }>;
    tone?: Tone;
    hint?: React.ReactNode;
    /** A line under the value, such as the change against last month. It never shares the value's line, so the value is never cut. */
    trend?: React.ReactNode;
    /** One cell of a row of figures that share a single frame (StatStrip), instead of a card of its own. */
    strip?: boolean;
}

export function StatCard({ label, value, icon: Icon, tone = 'neutral', hint, trend, strip = false }: StatCardProps): ReactElement {
    // A word in place of a number ("No reviews") is a state, not a figure:
    // smaller and muted, on the same line height as the numbers beside it.
    const isWord = typeof value === 'string' && !/\d/.test(value);
    const body = (
        <div className={cn('relative flex min-w-0 flex-1 flex-col', Icon ? 'sm:pr-11' : '')}>
            {Icon ? (
                <span
                    className={cn('absolute top-0 right-0 hidden size-8 items-center justify-center rounded-full sm:inline-flex', toneChip[tone])}
                    aria-hidden
                >
                    <Icon className="size-4" />
                </span>
            ) : null}
            {/* Two lines held on a phone, where a label that wraps would push its number below the one beside it. */}
            <p className="flex min-h-[2lh] items-start gap-2 text-[13px] leading-5 font-medium text-[hsl(var(--v2-fg-muted))] lg:min-h-0 lg:items-center">
                <span className="line-clamp-2">{label}</span>
            </p>
            <p
                className={cn(
                    'mt-2 truncate',
                    isWord
                        ? 'text-base leading-9 font-medium text-[hsl(var(--v2-fg-muted))]'
                        : 'text-2xl font-semibold tracking-[-0.02em] text-[hsl(var(--v2-fg))] tabular-nums sm:text-[28px] sm:leading-9',
                )}
                title={typeof value === 'string' ? value : undefined}
            >
                {value}
            </p>
            {trend}
            {hint ? <p className="mt-1 line-clamp-2 text-xs leading-5 text-[hsl(var(--v2-fg-muted))]">{hint}</p> : null}
        </div>
    );
    return strip ? (
        <div className="flex bg-[hsl(var(--v2-surface-1))] p-4 transition-colors duration-200 hover:bg-[hsl(var(--v2-surface-0)/0.6)] sm:p-5">{body}</div>
    ) : (
        <Card className="flex p-4 sm:p-5">{body}</Card>
    );
}

/** A row of figures in one frame, split by hairlines: the dashboard's summary reads as one block, not a wall of tiles. */
export function StatStrip({ className, children }: { className?: string; children: React.ReactNode }): ReactElement {
    return (
        <div
            className={cn(
                'grid gap-px overflow-hidden rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-border))] shadow-[var(--v2-shadow-xs)]',
                className,
            )}
        >
            {children}
        </div>
    );
}
