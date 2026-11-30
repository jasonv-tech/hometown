import * as React from 'react';
import { cn } from '@/admin/lib/cn';

type InputProps = React.InputHTMLAttributes<HTMLInputElement>;

/** Date and time fields the browser draws with its own mask ("mm/dd/yyyy"), which read as a value. */
const MASKED = ['date', 'datetime-local', 'time', 'month', 'week'];

export const Input = React.forwardRef<HTMLInputElement, InputProps>(({ className, type = 'text', ...props }, ref) => (
    <input
        ref={ref}
        type={type}
        className={cn(
            'flex h-9 w-full rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] px-3 py-1 text-sm text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-xs)] transition-colors outline-none placeholder:text-[hsl(var(--v2-fg-subtle))] focus:border-[hsl(var(--v2-primary))] focus:shadow-[var(--v2-shadow-focus)] disabled:cursor-not-allowed disabled:opacity-50',
            // Empty, its mask is dimmed like a placeholder, so it isn't taken for a date already set.
            MASKED.includes(type) && (props.value === '' || props.value == null) && 'text-[hsl(var(--v2-fg-subtle))]',
            className,
        )}
        {...props}
    />
));
Input.displayName = 'Input';
