import { useState, type FormEvent, type ReactElement, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { postJson } from '@/web/components/account/requests';

interface ItemSave<T, F> {
    editing: T | null;
    startFrom: (editing: T | null) => F;
    /** Where the item is saved, and the key of the list it answers with. */
    url: string;
    listKey: string;
    failMessage: string;
    onSaved: (items: T[]) => void;
    fields: (form: F, setForm: (form: F) => void) => ReactNode;
}

/** The form inside the dialog: it mounts each time the dialog opens, so it starts from the item being edited. */
function ItemForm<T, F extends object>({
    editing,
    startFrom,
    url,
    listKey,
    failMessage,
    onSaved,
    fields,
    onCancel,
}: ItemSave<T, F> & { onCancel: () => void }): ReactElement {
    const [form, setForm] = useState(() => startFrom(editing));
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        setSaving(true);
        setError(null);
        try {
            const data = await postJson<Partial<Record<string, T[]>>>(url, form);
            onSaved(data[listKey] ?? []);
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : failMessage);
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={(e) => void submit(e)} className="space-y-4">
            {fields(form, setForm)}
            {error && <p className="text-sm text-destructive">{error}</p>}
            <DialogFooter>
                <Button type="button" variant="outline" onClick={onCancel}>
                    Cancel
                </Button>
                <Button type="submit" loading={saving}>
                    {editing ? 'Save' : 'Add'}
                </Button>
            </DialogFooter>
        </form>
    );
}

/** Add or edit one item of the pro's account, a skill or a piece of equipment, saved as the dialog closes. */
export function AccountItemDialog<T, F extends object>({
    open,
    onOpenChange,
    title,
    description,
    ...save
}: ItemSave<T, F> & {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
}): ReactElement {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>
                <ItemForm
                    {...save}
                    onCancel={() => {
                        onOpenChange(false);
                    }}
                />
            </DialogContent>
        </Dialog>
    );
}
