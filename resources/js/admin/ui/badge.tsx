import type { ReactElement } from 'react';
import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/admin/lib/cn';

const badgeVariants = cva(
    // A badge is one short label: it never breaks onto a second line.
    'inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2 py-0.5 text-xs font-medium',
    {
        variants: {
            tone: {
                neutral: 'border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] text-[hsl(var(--v2-fg))]',
                primary: 'border-transparent bg-[hsl(var(--v2-primary-soft))] text-[hsl(var(--v2-fg))]',
                success: 'border-transparent bg-[hsl(var(--v2-success-soft))] text-[hsl(var(--v2-success-fg))]',
                warning: 'border-transparent bg-[hsl(var(--v2-warning-soft))] text-[hsl(var(--v2-warning-fg))]',
                destructive:
                    'border-transparent bg-[hsl(var(--v2-destructive-soft))] text-[hsl(var(--v2-destructive-fg))]',
                info: 'border-transparent bg-[hsl(var(--v2-info-soft))] text-[hsl(var(--v2-info-fg))]',
            },
        },
        defaultVariants: { tone: 'neutral' },
    },
);

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement>, VariantProps<typeof badgeVariants> {}

export function Badge({ className, tone, ...props }: BadgeProps): ReactElement {
    return <span className={cn(badgeVariants({ tone }), className)} {...props} />;
}
