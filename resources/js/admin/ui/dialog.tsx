import type { ReactElement } from 'react';
import * as React from 'react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { cn } from '@/admin/lib/cn';

/** The panel's dialog, on the panel's tokens, so it follows the panel's theme. */
export const Dialog = DialogPrimitive.Root;

export const DialogContent = React.forwardRef<
    React.ElementRef<typeof DialogPrimitive.Content>,
    React.ComponentPropsWithoutRef<typeof DialogPrimitive.Content> & { hideClose?: boolean }
>(({ className, children, hideClose = false, ...props }, ref) => (
    <DialogPrimitive.Portal>
        <DialogPrimitive.Overlay className="fixed inset-0 z-[var(--v2-z-dialog)] bg-[hsl(var(--v2-overlay)/.55)] data-[state=open]:animate-in data-[state=open]:fade-in-0" />
        <DialogPrimitive.Content
            ref={ref}
            className={cn(
                'fixed top-1/2 left-1/2 z-[var(--v2-z-dialog)] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-6 text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-lg)] outline-none',
                className,
            )}
            {...props}
        >
            {children}
            {!hideClose && (
                <DialogPrimitive.Close
                    className="absolute top-3 right-3 inline-flex size-9 items-center justify-center rounded-[var(--v2-radius-md)] text-[hsl(var(--v2-fg-muted))] hover:bg-[hsl(var(--v2-surface-2))] hover:text-[hsl(var(--v2-fg))] focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)]"
                    aria-label="Close"
                >
                    <X className="size-4" />
                </DialogPrimitive.Close>
            )}
        </DialogPrimitive.Content>
    </DialogPrimitive.Portal>
));
DialogContent.displayName = 'DialogContent';

export function DialogTitle({
    className,
    ...props
}: React.ComponentPropsWithoutRef<typeof DialogPrimitive.Title>): ReactElement {
    return (
        <DialogPrimitive.Title
            className={cn('text-base font-semibold text-[hsl(var(--v2-fg))]', className)}
            {...props}
        />
    );
}

export function DialogDescription({
    className,
    ...props
}: React.ComponentPropsWithoutRef<typeof DialogPrimitive.Description>): ReactElement {
    return (
        <DialogPrimitive.Description
            className={cn('mt-1.5 text-sm text-[hsl(var(--v2-fg-muted))]', className)}
            {...props}
        />
    );
}

export function DialogFooter({ className, ...props }: React.HTMLAttributes<HTMLDivElement>): ReactElement {
    return <div className={cn('mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end', className)} {...props} />;
}
