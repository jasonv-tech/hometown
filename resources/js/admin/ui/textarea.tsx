import * as React from 'react';
import { cn } from '@/admin/lib/cn';

type TextareaProps = React.TextareaHTMLAttributes<HTMLTextAreaElement>;

export const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(({ className, ...props }, ref) => (
    <textarea
        ref={ref}
        className={cn(
            'flex min-h-[80px] w-full rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] px-3 py-2 text-sm text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-xs)] outline-none placeholder:text-[hsl(var(--v2-fg-subtle))] focus:border-[hsl(var(--v2-primary))] focus:shadow-[var(--v2-shadow-focus)] disabled:cursor-not-allowed disabled:opacity-50',
            className,
        )}
        {...props}
    />
));
Textarea.displayName = 'Textarea';
