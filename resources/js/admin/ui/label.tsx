import * as React from 'react';
import * as RadixLabel from '@radix-ui/react-label';
import { cn } from '@/admin/lib/cn';

export const Label = React.forwardRef<
    React.ElementRef<typeof RadixLabel.Root>,
    React.ComponentPropsWithoutRef<typeof RadixLabel.Root>
>(({ className, ...props }, ref) => (
    <RadixLabel.Root
        ref={ref}
        className={cn('text-xs font-medium text-[hsl(var(--v2-fg-muted))]', className)}
        {...props}
    />
));
Label.displayName = 'Label';
