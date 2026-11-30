import type { ReactElement } from 'react';
import * as React from 'react';
import { cn } from '@/admin/lib/cn';

export function Card({ className, ...props }: React.HTMLAttributes<HTMLDivElement>): ReactElement {
    return (
        <div
            className={cn(
                'rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] shadow-[var(--v2-shadow-xs)]',
                className,
            )}
            {...props}
        />
    );
}

export function CardHeader({ className, ...props }: React.HTMLAttributes<HTMLDivElement>): ReactElement {
    return <div className={cn('flex flex-col gap-1 p-5', className)} {...props} />;
}

export function CardTitle({ className, children, ...props }: React.HTMLAttributes<HTMLHeadingElement>): ReactElement {
    return (
        <h3 className={cn('text-sm font-semibold text-[hsl(var(--v2-fg))]', className)} {...props}>
            {children}
        </h3>
    );
}

export function CardDescription({ className, ...props }: React.HTMLAttributes<HTMLParagraphElement>): ReactElement {
    return <p className={cn('text-sm text-[hsl(var(--v2-fg-muted))]', className)} {...props} />;
}

export function CardContent({ className, ...props }: React.HTMLAttributes<HTMLDivElement>): ReactElement {
    return <div className={cn('p-5 pt-0', className)} {...props} />;
}
