import * as React from 'react';
import { cn } from '@/admin/lib/cn';

type CheckboxProps = Omit<React.InputHTMLAttributes<HTMLInputElement>, 'type'>;

/** The native checkbox in the panel's color; with color-scheme it follows the theme. */
export const Checkbox = React.forwardRef<HTMLInputElement, CheckboxProps>(({ className, ...props }, ref) => (
    <input
        ref={ref}
        type="checkbox"
        className={cn(
            'size-4 shrink-0 cursor-pointer rounded-[var(--v2-radius-xs)] accent-[hsl(var(--v2-primary))] outline-none focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] disabled:cursor-not-allowed disabled:opacity-50',
            className,
        )}
        {...props}
    />
));
Checkbox.displayName = 'Checkbox';
