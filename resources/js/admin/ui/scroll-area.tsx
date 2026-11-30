import type { ReactElement } from 'react';
import * as React from 'react';
import * as RadixScroll from '@radix-ui/react-scroll-area';
import { cn } from '@/admin/lib/cn';

export function ScrollArea({
    className,
    children,
    viewportClassName,
}: {
    className?: string;
    children: React.ReactNode;
    viewportClassName?: string;
}): ReactElement {
    return (
        <RadixScroll.Root className={cn('relative overflow-hidden', className)}>
            <RadixScroll.Viewport className={cn('h-full w-full', viewportClassName)}>{children}</RadixScroll.Viewport>
            <RadixScroll.Scrollbar
                orientation="vertical"
                className="flex touch-none p-0.5 transition-colors select-none"
            >
                <RadixScroll.Thumb className="relative flex-1 rounded-full bg-[hsl(var(--v2-border-strong))]/50" />
            </RadixScroll.Scrollbar>
        </RadixScroll.Root>
    );
}
