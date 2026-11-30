import { useState, type FormEvent, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { TextField } from '@/web/components/account/TextField';
import type { Address } from './types';

type Key = 'line1' | 'line2' | 'city' | 'state' | 'zipcode';

/** One address to add or edit; the street field takes focus as it opens. */
export function AddressDialog({
    initial,
    onClose,
    onSave,
}: {
    initial: Address;
    onClose: () => void;
    onSave: (a: Address) => Promise<void>;
}): ReactElement {
    const [a, setA] = useState<Address>(initial);
    const [saving, setSaving] = useState(false);
    const field = (key: Key, id: string, label: string, extra: Record<string, string> = {}) => (
        <TextField
            id={id}
            label={label}
            {...extra}
            value={a[key] ?? ''}
            onValue={(v) => {
                setA({ ...a, [key]: v });
            }}
        />
    );

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        setSaving(true);
        await onSave(a);
        setSaving(false);
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{initial.id === 0 ? 'Add address' : 'Edit address'}</DialogTitle>
                </DialogHeader>
                <form onSubmit={(e) => void submit(e)} className="mt-3 space-y-3">
                    {field('line1', 'line1', 'Street')}
                    {field('line2', 'line2', 'Apt / suite (optional)')}
                    <div className="grid grid-cols-2 gap-3">
                        {field('city', 'city', 'City')}
                        {field('state', 'state', 'State')}
                    </div>
                    {field('zipcode', 'zipcode', 'ZIP', { inputMode: 'numeric' })}
                    <DialogFooter className="pt-2">
                        <Button type="button" variant="outline" onClick={onClose} disabled={saving}>
                            Cancel
                        </Button>
                        <Button type="submit" loading={saving}>
                            {saving ? 'Saving' : 'Save'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
