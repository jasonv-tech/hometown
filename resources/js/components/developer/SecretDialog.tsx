import React from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { IconCopy } from '@/components/icons';

/** A secret shown once, with a copy button: a new API key, or a webhook endpoint's signing secret. */
export function SecretDialog({
    secret,
    title,
    description,
    onClose,
    labels = { copy: 'Copy', copied: 'Copied', done: "I've saved it" },
}: {
    secret: string | null;
    title: string;
    description: string;
    onClose: () => void;
    /** The button texts, for a page in another language. */
    labels?: { copy: string; copied: string; done: string };
}): React.ReactElement {
    return (
        <Dialog
            open={secret !== null}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <div className="flex items-center gap-2">
                    <code className="min-w-0 flex-1 rounded-md bg-muted px-3 py-2 text-xs break-all">{secret}</code>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                            void navigator.clipboard.writeText(secret ?? '');
                            toast.success(labels.copied);
                        }}
                        aria-label={labels.copy}
                    >
                        <IconCopy className="h-4 w-4" />
                    </Button>
                </div>
                <DialogFooter>
                    <Button onClick={onClose}>{labels.done}</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
