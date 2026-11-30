import * as React from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/admin/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/admin/ui/dialog';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { SegmentedControl } from '@/admin/ui/segmented-control';
import type { Tenant } from './types';

type Expiry = 'none' | '30' | '90' | '365';

const EXPIRY: { value: Expiry; label: string }[] = [
    { value: 'none', label: 'Never' },
    { value: '30', label: '30 days' },
    { value: '90', label: '90 days' },
    { value: '365', label: 'A year' },
];

function FieldError({ message }: { message: string | undefined }): React.ReactElement | null {
    return message === undefined ? null : <p className="text-xs text-[hsl(var(--v2-destructive-fg))]">{message}</p>;
}

/** How many credits, and what they are worth at list price as they are typed. */
function CreditsField({
    credits,
    onChange,
    creditCents,
    error,
}: {
    credits: string;
    onChange: (value: string) => void;
    creditCents: number;
    error: string | undefined;
}): React.ReactElement {
    const amount = Number.parseInt(credits, 10);
    const worth = Number.isNaN(amount)
        ? null
        : ((amount * creditCents) / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' });
    return (
        <div className="space-y-1.5">
            <Label htmlFor="grant-credits">Credits</Label>
            <Input
                id="grant-credits"
                inputMode="numeric"
                value={credits}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
            />
            <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                {worth === null ? 'Worth nothing yet.' : `Worth ${worth} at list price.`}
            </p>
            <FieldError message={error} />
        </div>
    );
}

/** Credits for one account: how many and what they are worth at list price, when they expire, and why they are given. */
function GrantForm({
    tenant,
    creditCents,
    onClose,
}: {
    tenant: Tenant;
    creditCents: number;
    onClose: () => void;
}): React.ReactElement {
    const [credits, setCredits] = React.useState('');
    const [expiry, setExpiry] = React.useState<Expiry>('none');
    const [note, setNote] = React.useState('');
    const [errors, setErrors] = React.useState<Record<string, string>>({});
    const [busy, setBusy] = React.useState(false);
    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        setBusy(true);
        router.post(
            `/dashboard/v2/platform/tenants/${String(tenant.id)}/grant`,
            { credits, expires_in_days: expiry === 'none' ? null : Number(expiry), note },
            {
                preserveScroll: true,
                onSuccess: onClose,
                onError: setErrors,
                onFinish: () => {
                    setBusy(false);
                },
            },
        );
    };

    return (
        <form onSubmit={submit} className="space-y-4">
            <div>
                <DialogTitle>Grant credits to {tenant.name}</DialogTitle>
                <DialogDescription>A text estimate spends 10, one with photos 25 and a follow-up 5.</DialogDescription>
            </div>
            <CreditsField credits={credits} onChange={setCredits} creditCents={creditCents} error={errors['credits']} />
            <div className="space-y-1.5">
                <Label className="block">Expires</Label>
                <div>
                    <SegmentedControl aria-label="Expires" options={EXPIRY} value={expiry} onChange={setExpiry} />
                </div>
                <FieldError message={errors['expires_in_days']} />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="grant-note">Reason</Label>
                <Input
                    id="grant-note"
                    value={note}
                    onChange={(e) => {
                        setNote(e.target.value);
                    }}
                    placeholder="Beta allowance"
                />
                <FieldError message={errors['note']} />
            </div>
            <DialogFooter>
                <Button type="button" variant="outline" onClick={onClose}>
                    Cancel
                </Button>
                <Button type="submit" disabled={busy || credits.trim() === '' || note.trim() === ''}>
                    Grant
                </Button>
            </DialogFooter>
        </form>
    );
}

export function GrantDialog({
    tenant,
    creditCents,
    onClose,
}: {
    tenant: Tenant | null;
    creditCents: number;
    onClose: () => void;
}): React.ReactElement {
    return (
        <Dialog
            open={tenant !== null}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent>
                {/* Keyed by the account, so every opening starts with an empty form. */}
                {tenant === null ? null : (
                    <GrantForm key={tenant.id} tenant={tenant} creditCents={creditCents} onClose={onClose} />
                )}
            </DialogContent>
        </Dialog>
    );
}
