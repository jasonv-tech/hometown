import * as React from 'react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/admin/lib/cn';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap font-medium outline-none transition-colors disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0 focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)]',
    {
        variants: {
            variant: {
                primary:
                    'bg-[hsl(var(--v2-primary))] text-[hsl(var(--v2-fg-on-primary))] hover:bg-[hsl(var(--v2-primary-hover))] shadow-[var(--v2-shadow-xs)]',
                soft: 'bg-[hsl(var(--v2-primary-soft))] text-[hsl(var(--v2-fg))] hover:bg-[hsl(var(--v2-primary-soft))] hover:brightness-95',
                secondary:
                    'bg-[hsl(var(--v2-surface-2))] text-[hsl(var(--v2-fg))] hover:bg-[hsl(var(--v2-surface-3))] border border-[hsl(var(--v2-border))]',
                outline:
                    'border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] text-[hsl(var(--v2-fg))] hover:bg-[hsl(var(--v2-surface-2))]',
                ghost: 'text-[hsl(var(--v2-fg))] hover:bg-[hsl(var(--v2-surface-2))]',
                subtle: 'text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))] hover:bg-[hsl(var(--v2-surface-2))]',
                destructive: 'bg-[hsl(var(--v2-destructive))] text-white hover:brightness-110',
                // A way out that ends something, shown next to other actions without shouting.
                'destructive-outline':
                    'border border-[hsl(var(--v2-destructive)/.45)] bg-[hsl(var(--v2-surface-0))] text-[hsl(var(--v2-destructive-fg))] hover:bg-[hsl(var(--v2-destructive-soft))]',
                link: 'text-[hsl(var(--v2-fg))] underline-offset-4 hover:underline',
            },
            size: {
                sm: 'h-8 rounded-[var(--v2-radius-md)] px-3 text-xs',
                md: 'h-9 rounded-[var(--v2-radius-md)] px-4 text-sm',
                lg: 'h-11 rounded-[var(--v2-radius-lg)] px-6 text-base',
                icon: 'size-9 rounded-[var(--v2-radius-md)]',
                'icon-sm': 'size-8 rounded-[var(--v2-radius-md)]',
            },
        },
        defaultVariants: { variant: 'primary', size: 'md' },
    },
);

export interface ButtonProps
    extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
    loading?: boolean;
}

const Spinner = () => (
    <svg className="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden>
        <circle cx="12" cy="12" r="10" stroke="currentColor" strokeOpacity="0.25" strokeWidth="4" />
        <path d="M4 12a8 8 0 018-8" stroke="currentColor" strokeWidth="4" strokeLinecap="round" />
    </svg>
);

export const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
    ({ className, variant, size, asChild, loading, disabled, children, ...props }, ref) => {
        // Radix Slot (asChild) calls React.Children.only and forwards props to exactly one element, so with asChild the
        // children pass through untouched and the spinner is skipped: a spinner and a link cannot be siblings there.
        if (asChild) {
            return (
                <Slot ref={ref} className={cn(buttonVariants({ variant, size }), className)} {...props}>
                    {children as React.ReactElement}
                </Slot>
            );
        }

        return (
            <button
                ref={ref}
                disabled={disabled || loading}
                className={cn(buttonVariants({ variant, size }), className)}
                {...props}
            >
                {loading ? <Spinner /> : null}
                {children}
            </button>
        );
    },
);
Button.displayName = 'Button';

export { buttonVariants };
