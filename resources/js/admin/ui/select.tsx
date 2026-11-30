import * as React from 'react';
import { ChevronDown } from 'lucide-react';
import { cn } from '@/admin/lib/cn';

type SelectProps = React.SelectHTMLAttributes<HTMLSelectElement>;

/** A native select dressed like Input: same height, border and focus, with its chevron. */
export const Select = React.forwardRef<HTMLSelectElement, SelectProps>(({ className, children, ...props }, ref) => (
    <div className={cn('relative w-full min-w-0', className)}>
        <select
            ref={ref}
            className="h-9 w-full min-w-0 cursor-pointer appearance-none truncate rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] py-1 pr-9 pl-3 text-sm text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-xs)] transition-colors outline-none focus:border-[hsl(var(--v2-primary))] focus:shadow-[var(--v2-shadow-focus)] disabled:cursor-not-allowed disabled:opacity-50"
            {...props}
        >
            {children}
        </select>
        <ChevronDown
            aria-hidden
            className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-[hsl(var(--v2-fg-subtle))]"
        />
    </div>
));
Select.displayName = 'Select';
