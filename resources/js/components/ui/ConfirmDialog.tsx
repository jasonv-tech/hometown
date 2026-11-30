import { useCallback, useRef, useState, type ReactElement } from 'react';
import { AlertTriangle, Info } from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type Variant = 'danger' | 'warning' | 'info';

export interface ConfirmOptions {
    title: string;
    description: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: Variant;
}

// A warning sign only where something is lost or risky; a plain question gets an "i".
const variantStyles: Record<Variant, { Icon: typeof Info; icon: string; button: string }> = {
    danger: {
        Icon: AlertTriangle,
        icon: 'bg-destructive/10 text-danger-ink',
        button: 'bg-destructive hover:bg-destructive text-white',
    },
    warning: {
        Icon: AlertTriangle,
        icon: 'bg-muted text-warning-ink',
        button: 'bg-warning hover:bg-warning text-white',
    },
    info: {
        Icon: Info,
        icon: 'bg-portal-accent-soft text-foreground',
        button: 'bg-portal-accent text-portal-accent-fg hover:opacity-90',
    },
};

export interface Confirm {
    confirm: (opts: ConfirmOptions) => Promise<boolean>;
    ConfirmDialog: ReactElement;
}

export function useConfirm(): Confirm {
    const [open, setOpen] = useState(false);
    const [options, setOptions] = useState<ConfirmOptions>({
        title: '',
        description: '',
    });
    const resolveRef = useRef<((value: boolean) => void) | null>(null);

    const confirm = useCallback((opts: ConfirmOptions): Promise<boolean> => {
        setOptions(opts);
        setOpen(true);
        return new Promise<boolean>((resolve) => {
            resolveRef.current = resolve;
        });
    }, []);

    const handleConfirm = useCallback(() => {
        setOpen(false);
        resolveRef.current?.(true);
        resolveRef.current = null;
    }, []);

    const handleCancel = useCallback(() => {
        setOpen(false);
        resolveRef.current?.(false);
        resolveRef.current = null;
    }, []);

    const variant = options.variant ?? 'danger';
    const styles = variantStyles[variant];

    const ConfirmDialogComponent = (
        <Dialog
            open={open}
            onOpenChange={(v) => {
                if (!v) handleCancel();
            }}
        >
            <DialogContent className="max-w-md" showCloseButton={false}>
                <DialogHeader>
                    {/* On a phone the header is centered, so the icon sits above the words, not beside them. */}
                    <div className="flex flex-col items-center gap-3 sm:flex-row sm:items-start sm:gap-4">
                        <div
                            className={cn(
                                'flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                                styles.icon,
                            )}
                        >
                            <styles.Icon className="h-5 w-5" aria-hidden="true" />
                        </div>
                        <div className="space-y-1.5">
                            <DialogTitle>{options.title}</DialogTitle>
                            <DialogDescription>{options.description}</DialogDescription>
                        </div>
                    </div>
                </DialogHeader>
                <DialogFooter className="mt-2">
                    <Button variant="outline" onClick={handleCancel}>
                        {options.cancelLabel ?? 'Cancel'}
                    </Button>
                    <Button className={styles.button} onClick={handleConfirm}>
                        {options.confirmLabel ?? 'Confirm'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );

    return { confirm, ConfirmDialog: ConfirmDialogComponent };
}
