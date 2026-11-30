import type { ReactElement } from 'react';
import * as React from 'react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/admin/lib/cn';

export interface EmptyStateProps {
    icon?: LucideIcon | undefined;
    title: string;
    description?: string | undefined;
    action?: React.ReactNode | undefined;
    className?: string | undefined;
}

export function EmptyState({ icon: Icon, title, description, action, className }: EmptyStateProps): ReactElement {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center gap-3 rounded-[var(--v2-radius-lg)] border border-dashed border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] px-6 py-12 text-center',
                className,
            )}
        >
            {Icon ? (
                <div className="flex size-12 items-center justify-center rounded-full bg-[hsl(var(--v2-surface-2))] text-[hsl(var(--v2-fg-muted))]">
                    <Icon className="size-5" />
                </div>
            ) : null}
            <div>
                <p className="text-sm font-semibold text-[hsl(var(--v2-fg))]">{title}</p>
                {description ? (
                    <p className="mt-1 text-sm [text-wrap:balance] text-[hsl(var(--v2-fg-muted))]">{description}</p>
                ) : null}
            </div>
            {action ? <div className="mt-2">{action}</div> : null}
        </div>
    );
}
