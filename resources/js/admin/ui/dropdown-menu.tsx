import type { ReactElement } from 'react';
import * as React from 'react';
import * as Menu from '@radix-ui/react-dropdown-menu';
import { cn } from '@/admin/lib/cn';

export const DropdownMenu = Menu.Root;
export const DropdownMenuTrigger = Menu.Trigger;

export const DropdownMenuContent = React.forwardRef<
    React.ElementRef<typeof Menu.Content>,
    React.ComponentPropsWithoutRef<typeof Menu.Content>
>(({ className, sideOffset = 6, align = 'end', ...props }, ref) => (
    <Menu.Portal>
        <Menu.Content
            ref={ref}
            sideOffset={sideOffset}
            align={align}
            className={cn(
                'z-[var(--v2-z-dropdown)] min-w-48 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-1 text-sm text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-md)]',
                className,
            )}
            {...props}
        />
    </Menu.Portal>
));
DropdownMenuContent.displayName = 'DropdownMenuContent';

export const DropdownMenuItem = React.forwardRef<
    React.ElementRef<typeof Menu.Item>,
    React.ComponentPropsWithoutRef<typeof Menu.Item> & { tone?: 'default' | 'destructive' }
>(({ className, tone = 'default', ...props }, ref) => (
    <Menu.Item
        ref={ref}
        className={cn(
            'flex min-h-9 cursor-pointer items-center gap-2 rounded-[var(--v2-radius-sm)] px-2.5 outline-none select-none [&_svg]:size-4 [&_svg]:shrink-0',
            'data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-[hsl(var(--v2-surface-2))]',
            tone === 'destructive' ? 'text-[hsl(var(--v2-destructive-fg))]' : '[&_svg]:text-[hsl(var(--v2-fg-muted))]',
            className,
        )}
        {...props}
    />
));
DropdownMenuItem.displayName = 'DropdownMenuItem';

export function DropdownMenuSeparator({ className }: { className?: string }): ReactElement {
    return <Menu.Separator className={cn('my-1 h-px bg-[hsl(var(--v2-border))]', className)} />;
}
