import type { ReactElement } from 'react';
import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const cardVariants = cva('bg-card text-card-foreground flex flex-col overflow-hidden rounded-[var(--radius-card)]', {
    variants: {
        variant: {
            default: 'border border-border/80 shadow-[var(--surface-highlight),var(--shadow-tile)]',
            flat: 'border border-border',
            tonal: 'bg-muted dark:bg-muted',
            elevated: 'border border-border/70 shadow-[var(--surface-highlight),var(--shadow-tile-hover)]',
            interactive:
                'lift border border-border/80 shadow-[var(--surface-highlight),var(--shadow-tile)] cursor-pointer',
        },
    },
    defaultVariants: { variant: 'default' },
});

function Card({
    className,
    variant,
    ...props
}: React.ComponentProps<'div'> & VariantProps<typeof cardVariants>): ReactElement {
    return <div data-slot="card" className={cn(cardVariants({ variant }), className)} {...props} />;
}

function CardHeader({ className, ...props }: React.ComponentProps<'div'>): ReactElement {
    return (
        <div
            data-slot="card-header"
            className={cn(
                '@container/card-header grid auto-rows-min grid-rows-[auto_auto] items-start gap-1.5 p-4 pb-2 has-data-[slot=card-action]:grid-cols-[1fr_auto] [.border-b]:pb-4',
                className,
            )}
            {...props}
        />
    );
}

function CardTitle({ className, ...props }: React.ComponentProps<'div'>): ReactElement {
    return (
        <div data-slot="card-title" className={cn('leading-snug font-semibold tracking-tight', className)} {...props} />
    );
}

function CardDescription({ className, ...props }: React.ComponentProps<'div'>): ReactElement {
    return <div data-slot="card-description" className={cn('text-sm text-muted-foreground', className)} {...props} />;
}

function CardContent({ className, ...props }: React.ComponentProps<'div'>): ReactElement {
    return <div data-slot="card-content" className={cn('p-4 pt-2', className)} {...props} />;
}

export { Card, CardHeader, CardTitle, CardDescription, CardContent };
