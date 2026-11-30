import React, { useCallback, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { csrfToken } from '@/lib/csrf';

/**
 * A sensitive change answers 423 password_confirmation_required when the password was last confirmed
 * more than ten minutes ago (RequireConfirmedPassword). run() then asks for it in a dialog and sends
 * the same request once more, so the form the user filled in is never lost.
 */

export type Json = Record<string, unknown>;

export interface JsonResult {
    ok: boolean;
    status: number;
    data: Json;
}

export type Run = (request: () => Promise<JsonResult>) => Promise<JsonResult | null>;

const isJson = (value: unknown): value is Json => typeof value === 'object' && value !== null && !Array.isArray(value);

export const text = (value: unknown): string | null => (typeof value === 'string' ? value : null);

export async function sendJson(
    url: string,
    method: 'POST' | 'PUT' | 'PATCH' | 'DELETE' = 'POST',
    body: Json = {},
): Promise<JsonResult> {
    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        credentials: 'same-origin',
        ...(method === 'DELETE' ? {} : { body: JSON.stringify(body) }),
    });
    const data: unknown = await res.json().catch(() => ({}));
    return { ok: res.ok, status: res.status, data: isJson(data) ? data : {} };
}

/** The first validation message, or the message, or a plain fallback. */
export function firstError(data: Json): string {
    const errors = data['errors'];
    if (isJson(errors)) {
        const first: unknown = Object.values(errors)[0];
        if (Array.isArray(first) && typeof first[0] === 'string') return first[0];
    }
    return text(data['message']) ?? 'That did not work. Try again.';
}

const CONFIRM_URL = '/portal/account/security/confirm-password';

export function usePasswordConfirm(): { run: Run; dialog: React.ReactElement } {
    const [open, setOpen] = useState(false);
    const [setPasswordUrl, setSetPasswordUrl] = useState<string | null>(null);
    const settleRef = useRef<((confirmed: boolean) => void) | null>(null);

    const finish = (confirmed: boolean): void => {
        setOpen(false);
        settleRef.current?.(confirmed);
        settleRef.current = null;
    };

    const run = useCallback<Run>(async (request) => {
        const first = await request();
        if (first.status !== 423 || first.data['code'] !== 'password_confirmation_required') return first;
        setSetPasswordUrl(text(first.data['set_password_url']));
        const confirmed = await new Promise<boolean>((resolve) => {
            settleRef.current = resolve;
            setOpen(true);
        });
        return confirmed ? request() : null;
    }, []);

    const dialog = (
        <PasswordConfirmDialog
            open={open}
            setPasswordUrl={setPasswordUrl}
            onNoPassword={setSetPasswordUrl}
            onConfirmed={() => {
                finish(true);
            }}
            onCancel={() => {
                finish(false);
            }}
        />
    );

    return { run, dialog };
}

interface DialogProps {
    open: boolean;
    setPasswordUrl: string | null;
    onNoPassword: (url: string | null) => void;
    onConfirmed: () => void;
    onCancel: () => void;
}

function PasswordConfirmDialog({
    open,
    setPasswordUrl,
    onNoPassword,
    onConfirmed,
    onCancel,
}: DialogProps): React.ReactElement {
    const [password, setPassword] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const submit = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        const { ok, status, data } = await sendJson(CONFIRM_URL, 'POST', { password });
        setBusy(false);
        if (ok) {
            setPassword('');
            onConfirmed();
        } else if (status === 409) {
            onNoPassword(text(data['set_password_url']) ?? setPasswordUrl);
        } else {
            setError(firstError(data));
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(o) => {
                if (!o) onCancel();
            }}
        >
            <DialogContent>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void submit();
                    }}
                    className="space-y-4"
                >
                    <DialogHeader>
                        <DialogTitle>Confirm your password</DialogTitle>
                        <DialogDescription>
                            For a change like this we ask for your password again. It stays confirmed for 10 minutes.
                        </DialogDescription>
                    </DialogHeader>
                    <PasswordField value={password} onChange={setPassword} />
                    {setPasswordUrl && <NoPasswordYet url={setPasswordUrl} />}
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onCancel}>
                            Cancel
                        </Button>
                        <Button type="submit" loading={busy} disabled={password === ''}>
                            Confirm
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function NoPasswordYet({ url }: { url: string }): React.ReactElement {
    return (
        <p className="text-sm text-muted-foreground">
            Signed up with Google or Apple and never set a password?{' '}
            <a className="font-medium text-foreground underline-offset-4 hover:underline" href={url}>
                Set a password
            </a>
            , then come back.
        </p>
    );
}

function PasswordField({ value, onChange }: { value: string; onChange: (value: string) => void }): React.ReactElement {
    return (
        <div className="space-y-1.5">
            <Label htmlFor="confirm-password">Password</Label>
            <Input
                id="confirm-password"
                type="password"
                autoComplete="current-password"
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
            />
        </div>
    );
}
