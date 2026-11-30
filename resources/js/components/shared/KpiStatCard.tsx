import type { ReactElement } from 'react';
import * as React from 'react';
import { cn } from '@/lib/utils';

/**
 * One number of a KPI strip: its label, the figure and an optional line under it, flat as in a
 * CRM's summary bar. `icon` and `accentColor` stay in the props for the pages that pass them.
 */

export type AccentColor = 'indigo' | 'emerald' | 'amber' | 'sky' | 'violet' | 'rose' | 'blue' | 'orange' | 'slate';

interface KpiStatCardProps {
    label: string;
    value: string | number;
    sub?: string | undefined;
    icon: React.ComponentType<{ className?: string | undefined }>;
    accentColor?: AccentColor | undefined;
    href?: string | undefined;
    className?: string | undefined;
}

export function KpiStatCard({ label, value, sub, href, className }: KpiStatCardProps): ReactElement {
    // A word in place of a number ("None yet") is a state, not a figure: muted, on the numbers' line height.
    const isWord = typeof value === 'string' && !/\d/.test(value);

    const inner = (
        <div
            data-interactive={href ? '' : undefined}
            className={cn(
                'relative overflow-hidden rounded-lg border border-border bg-card px-4 py-3',
                href && 'cursor-pointer',
                className,
            )}
        >
            <p
                className="line-clamp-2 min-h-[2lh] text-xs leading-snug font-medium text-muted-foreground sm:line-clamp-1 sm:min-h-0"
                title={label}
            >
                {label}
            </p>
            <p
                className={cn(
                    'mt-1',
                    isWord
                        ? 'text-sm leading-7 font-medium text-muted-foreground'
                        : 'num-tabular font-display text-xl font-semibold tracking-tight text-foreground sm:text-2xl',
                )}
            >
                {value}
            </p>
            {/* Two lines at most: one cut "Plus $350 from a job with no customer on file" at "on…". */}
            {sub && (
                <p className="mt-0.5 line-clamp-2 text-xs [text-wrap:balance] text-muted-foreground" title={sub}>
                    {sub}
                </p>
            )}
        </div>
    );

    // The portal is not an Inertia app: a plain link, as every other portal link.
    if (href)
        return (
            <a
                href={href}
                className="block rounded-[inherit] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                {inner}
            </a>
        );
    return inner;
}
