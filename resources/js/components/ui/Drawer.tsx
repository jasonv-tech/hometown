import type { ReactElement } from 'react';
import * as React from 'react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { cn } from '@/lib/utils';

type Side = 'right' | 'left';

interface DrawerProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    side?: Side;
    title?: React.ReactNode;
    description?: React.ReactNode;
    className?: string;
    children: React.ReactNode;
    width?: string;
}

export function Drawer({
    open,
    onOpenChange,
    side = 'right',
    title,
    description,
    className,
    width = 'max-w-xl',
    children,
}: DrawerProps): ReactElement {
    const sideClasses =
        side === 'right'
            ? 'right-0 top-0 h-full border-l data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:slide-out-to-right data-[state=open]:slide-in-from-right'
            : 'left-0 top-0 h-full border-r data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:slide-out-to-left data-[state=open]:slide-in-from-left';

    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/40 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0" />
                <DialogPrimitive.Content
                    className={cn(
                        'fixed z-50 flex w-full flex-col bg-background shadow-xl outline-none',
                        sideClasses,
                        width,
                        className,
                    )}
                >
                    <div className="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                        <div className="min-w-0">
                            {title ? (
                                <DialogPrimitive.Title className="truncate text-base font-semibold text-foreground">
                                    {title}
                                </DialogPrimitive.Title>
                            ) : null}
                            {description ? (
                                <DialogPrimitive.Description className="mt-1 text-sm text-muted-foreground">
                                    {description}
                                </DialogPrimitive.Description>
                            ) : null}
                        </div>
                        <DialogPrimitive.Close
                            className="rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            aria-label="Close"
                        >
                            <X className="h-4 w-4" />
                        </DialogPrimitive.Close>
                    </div>
                    <div className="flex-1 overflow-y-auto">{children}</div>
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}
