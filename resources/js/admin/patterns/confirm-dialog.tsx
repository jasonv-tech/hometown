import * as React from 'react';
import { AlertTriangle, Info } from 'lucide-react';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/admin/ui/dialog';
import { Button } from '@/admin/ui/button';
import { Label } from '@/admin/ui/label';
import { Textarea } from '@/admin/ui/textarea';
import { cn } from '@/admin/lib/cn';

type Tone = 'danger' | 'warning' | 'info';

export interface ConfirmOptions {
    title: string;
    /** A sentence, or a few short lines of what happens. */
    description: React.ReactNode;
    confirmLabel?: string | undefined;
    cancelLabel?: string | undefined;
    variant?: Tone | undefined;
    /** In place of the tone's own icon, when the dialog is about something more particular. */
    icon?: React.ReactNode | undefined;
    /**
     * Ask why before going ahead. The reason is required and comes back from
     * `ask()`; use it where the person on the other end is told the reason.
     */
    reason?: { label: string; placeholder?: string } | undefined;
}

const TONES: Record<Tone, string> = {
    danger: 'bg-[hsl(var(--v2-destructive-soft))] text-[hsl(var(--v2-destructive-fg))]',
    warning: 'bg-[hsl(var(--v2-warning-soft))] text-[hsl(var(--v2-warning-fg))]',
    info: 'bg-[hsl(var(--v2-info-soft))] text-[hsl(var(--v2-info-fg))]',
};

/** A dangerous step starts on the way out: one Enter too many must not delete or suspend. */
function Footer({
    options,
    tone,
    needsReason,
    ready,
    onCancel,
}: {
    options: ConfirmOptions;
    tone: Tone;
    needsReason: boolean;
    ready: boolean;
    onCancel: () => void;
}): React.ReactElement {
    return (
        <DialogFooter>
            {/* A dangerous step starts on the way out: one Enter too many must not delete or suspend. */}
            <Button
                type="button"
                variant="outline"
                data-autofocus={tone === 'danger' && !needsReason ? true : undefined}
                onClick={onCancel}
            >
                {options.cancelLabel ?? 'Cancel'}
            </Button>
            <Button
                type="submit"
                variant={tone === 'danger' ? 'destructive' : 'primary'}
                disabled={!ready}
                data-autofocus={tone !== 'danger' && !needsReason ? true : undefined}
            >
                {options.confirmLabel ?? 'Confirm'}
            </Button>
        </DialogFooter>
    );
}

interface BodyProps {
    options: ConfirmOptions;
    reason: string;
    setReason: (reason: string) => void;
    settle: (value: string | null) => void;
}

/** What the dialog asks, the reason when one is needed, and the two ways out. */
function ConfirmBody({ options, reason, setReason, settle }: BodyProps): React.ReactElement {
    const tone = options.variant ?? 'danger';
    const needsReason = Boolean(options.reason);
    const ready = !needsReason || reason.trim().length > 0;
    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                if (ready) settle(needsReason ? reason.trim() : '');
            }}
        >
            <div className="flex items-start gap-4">
                <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-full', TONES[tone])}>
                    {/* A warning sign asks for care; an informative dialog does not. */}
                    {options.icon ??
                        (tone === 'info' ? (
                            <Info className="size-5" aria-hidden />
                        ) : (
                            <AlertTriangle className="size-5" aria-hidden />
                        ))}
                </span>
                <div className="min-w-0">
                    <DialogTitle>{options.title}</DialogTitle>
                    <DialogDescription asChild>
                        <div>{options.description}</div>
                    </DialogDescription>
                </div>
            </div>
            {options.reason ? (
                <div className="mt-5 space-y-1.5">
                    <Label htmlFor="confirm-reason">{options.reason.label}</Label>
                    <Textarea
                        id="confirm-reason"
                        data-autofocus
                        value={reason}
                        onChange={(e) => {
                            setReason(e.target.value);
                        }}
                        placeholder={options.reason.placeholder}
                        rows={3}
                        maxLength={500}
                    />
                </div>
            ) : null}
            <Footer
                options={options}
                tone={tone}
                needsReason={needsReason}
                ready={ready}
                onCancel={() => {
                    settle(null);
                }}
            />
        </form>
    );
}

export interface Confirmer {
    confirm: (opts: ConfirmOptions) => Promise<boolean>;
    ask: (opts: ConfirmOptions & { reason: NonNullable<ConfirmOptions['reason']> }) => Promise<string | null>;
    ConfirmDialog: React.ReactElement;
}

/**
 * `confirm()` resolves true or false; `ask()` resolves the typed reason, or
 * null when the admin backs out. Render `ConfirmDialog` once in the page.
 */
export function useConfirm(): Confirmer {
    const [options, setOptions] = React.useState<ConfirmOptions | null>(null);
    const [reason, setReason] = React.useState('');
    const resolverRef = React.useRef<((value: string | null) => void) | null>(null);
    // Where the keyboard was before the dialog opened. The dialog has no trigger of its own,
    // so without this the focus falls to the page and the admin loses their place.
    const returnFocusRef = React.useRef<HTMLElement | null>(null);

    const open = React.useCallback((opts: ConfirmOptions) => {
        returnFocusRef.current = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setReason('');
        setOptions(opts);
        return new Promise<string | null>((resolve) => {
            resolverRef.current = resolve;
        });
    }, []);

    const confirm = React.useCallback(
        async (opts: ConfirmOptions) => (await open({ ...opts, reason: undefined })) !== null,
        [open],
    );
    const ask = React.useCallback(
        (opts: ConfirmOptions & { reason: NonNullable<ConfirmOptions['reason']> }) => open(opts),
        [open],
    );

    const settle = (value: string | null): void => {
        resolverRef.current?.(value);
        resolverRef.current = null;
        setOptions(null);
    };

    const ConfirmDialog = (
        <Dialog
            open={options !== null}
            onOpenChange={(isOpen) => {
                if (!isOpen) settle(null);
            }}
        >
            <DialogContent
                hideClose
                role="alertdialog"
                // The reason when one is asked; else the safe button for a danger, the confirm one otherwise.
                onOpenAutoFocus={(event) => {
                    const target = (event.currentTarget as HTMLElement | null)?.querySelector<HTMLElement>(
                        '[data-autofocus]',
                    );
                    if (!target) return;
                    event.preventDefault();
                    target.focus();
                }}
                onCloseAutoFocus={(event) => {
                    event.preventDefault();
                    returnFocusRef.current?.focus();
                }}
            >
                {options ? (
                    <ConfirmBody options={options} reason={reason} setReason={setReason} settle={settle} />
                ) : null}
            </DialogContent>
        </Dialog>
    );

    return { confirm, ask, ConfirmDialog };
}
