import type { ReactElement } from 'react';
import { cn } from '@/admin/lib/cn';

export function Skeleton({ className, ...props }: React.HTMLAttributes<HTMLDivElement>): ReactElement {
    return (
        <div
            className={cn('animate-pulse rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-surface-2))]', className)}
            {...props}
        />
    );
}
