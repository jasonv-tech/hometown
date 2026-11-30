import type { ReactElement } from 'react';
import * as React from 'react';
import { cn } from '@/admin/lib/cn';

export function Kbd({ className, children, ...props }: React.HTMLAttributes<HTMLElement>): ReactElement {
    return (
        <kbd
            className={cn(
                'inline-flex h-5 min-w-5 items-center justify-center rounded border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] px-1 font-mono text-[10px] font-medium text-[hsl(var(--v2-fg-muted))] uppercase shadow-[var(--v2-shadow-xs)]',
                className,
            )}
            {...props}
        >
            {children}
        </kbd>
    );
}
