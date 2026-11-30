import type { ReactElement } from 'react';
import * as React from 'react';
import * as TabsPrimitive from '@radix-ui/react-tabs';
import { cn } from '@/lib/utils';
import { useTabScroller } from '@/lib/tabScroller';

function Tabs({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.Root>): ReactElement {
    return <TabsPrimitive.Root data-slot="tabs" className={cn('flex flex-col gap-2', className)} {...props} />;
}

function TabsList({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.List>): ReactElement {
    // Only a list wider than its box fades its right edge, and the chosen tab is kept in view.
    const [ref, overflows] = useTabScroller<HTMLDivElement>('[data-state="active"]');

    return (
        <TabsPrimitive.List
            ref={ref}
            data-slot="tabs-list"
            data-overflow={overflows || undefined}
            className={cn(
                // Scrolls sideways instead of pushing the page past a phone's width; the
                // faded right edge says there is more to swipe to.
                'inline-flex h-10 w-fit max-w-full snap-x items-center justify-start overflow-x-auto rounded-lg bg-muted p-[3px] text-muted-foreground [scrollbar-width:none] data-[overflow]:[mask-image:linear-gradient(to_right,black_85%,transparent)] md:h-9 [&::-webkit-scrollbar]:hidden',
                className,
            )}
            {...props}
        />
    );
}

function TabsTrigger({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.Trigger>): ReactElement {
    return (
        <TabsPrimitive.Trigger
            data-slot="tabs-trigger"
            className={cn(
                // Muted until chosen, in both themes; the chosen one is a raised card with a border.
                "inline-flex h-[calc(100%-1px)] flex-1 shrink-0 snap-start items-center justify-center gap-1.5 rounded-md border border-transparent px-3 py-1 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-1 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-50 data-[state=active]:border-border data-[state=active]:bg-card data-[state=active]:text-foreground data-[state=active]:shadow-sm [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
                className,
            )}
            {...props}
        />
    );
}

function TabsContent({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.Content>): ReactElement {
    return (
        <TabsPrimitive.Content data-slot="tabs-content" className={cn('flex-1 outline-none', className)} {...props} />
    );
}

export { Tabs, TabsList, TabsTrigger, TabsContent };
