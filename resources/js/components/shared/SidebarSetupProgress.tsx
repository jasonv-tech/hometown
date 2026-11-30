import type { ReactElement } from 'react';
import { cn } from '@/lib/utils';

export interface SetupItem {
    key: string;
    label: string;
    done: boolean;
    href?: string;
}

interface Props {
    title?: string;
    items: SetupItem[];
    className?: string;
}

/**
 * SidebarSetupProgress, pinned at the bottom of the sidebar: how far setup is, a bar, and only the next step to take,
 * so it never crowds the menu above it. Gone once every step is done. More in
 * docs/internal/audit/SidebarSetupProgress.tsx.md.
 */
export function SidebarSetupProgress({ title = 'Setup', items, className }: Props): ReactElement | null {
    if (items.length === 0) return null;
    const done = items.filter((i) => i.done).length;
    const total = items.length;
    const next = items.find((i) => !i.done);
    if (next === undefined) return null;
    const pct = Math.round((done / total) * 100);
    const step = (
        <>
            <span className="min-w-0 flex-1 truncate">{next.label}</span>
            <span aria-hidden className="shrink-0 text-sidebar-foreground/45 transition-transform group-hover:translate-x-0.5">
                &rarr;
            </span>
        </>
    );
    return (
        <div className={cn('rounded-lg border border-sidebar-border/70 bg-sidebar-accent/35 px-2.5 py-2', className)}>
            <div className="flex items-center justify-between gap-2">
                <p className="text-[12px] font-semibold text-sidebar-foreground">{title}</p>
                <p className="num-tabular text-[11px] text-sidebar-foreground/55">
                    {done} of {total}
                </p>
            </div>
            <div className="mt-1.5 h-1 overflow-hidden rounded-full bg-sidebar-border/60">
                <div
                    className="h-full rounded-full bg-portal-accent transition-[width] duration-700"
                    style={{ width: `${String(pct)}%` }}
                />
            </div>
            {next.href ? (
                <a
                    href={next.href}
                    className="group mt-2 flex items-center gap-2 text-[12px] text-sidebar-foreground/85 transition-colors hover:text-sidebar-foreground"
                >
                    {step}
                </a>
            ) : (
                <p className="mt-2 flex items-center gap-2 text-[12px] text-sidebar-foreground/85">{step}</p>
            )}
        </div>
    );
}
