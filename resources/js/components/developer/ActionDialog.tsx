import React from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/** Asks before a change to a key or an endpoint, shows what the server answered, and waits while it runs. */
export function ActionDialog({
    open,
    title,
    description,
    confirmLabel,
    destructive = false,
    busy,
    error,
    onConfirm,
    onClose,
    children,
    cancelLabel = 'Keep it',
}: {
    open: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    destructive?: boolean;
    busy: boolean;
    error: string | null;
    onConfirm: () => void;
    onClose: () => void;
    children?: React.ReactNode;
    cancelLabel?: string;
}): React.ReactElement {
    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) onClose();
            }}
        >
            <DialogContent>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        onConfirm();
                    }}
                    className="space-y-4"
                >
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
                    </DialogHeader>
                    {children}
                    {error === null ? null : (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            {cancelLabel}
                        </Button>
                        <Button type="submit" variant={destructive ? 'destructive' : 'default'} loading={busy}>
                            {confirmLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
