import { useState, type ReactElement } from 'react';
import { toast } from 'sonner';
import { PlusCircle, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useConfirm } from '@/components/ui/ConfirmDialog';
import { AddressDialog } from './AddressDialog';
import { errorText, removeAddress, saveAddress } from './addressRequests';
import type { Address } from './types';

function AddressRow({ a, onEdit, onRemove }: { a: Address; onEdit: () => void; onRemove: () => void }): ReactElement {
    return (
        <li className="flex items-start justify-between gap-3 rounded-lg border border-border bg-card p-3">
            <div className="min-w-0">
                <p className="text-sm font-medium text-foreground">
                    {a.line1 || '—'}
                    {a.is_default && (
                        <span className="ml-2 rounded-full bg-muted px-2 py-0.5 text-[11px] font-semibold tracking-wider text-foreground uppercase">
                            Default
                        </span>
                    )}
                </p>
                <p className="text-xs text-muted-foreground">
                    {[a.city, a.state, a.zipcode].filter(Boolean).join(', ') || 'Address incomplete'}
                </p>
            </div>
            <div className="flex gap-1">
                <Button size="sm" variant="outline" onClick={onEdit}>
                    Edit
                </Button>
                <Button size="sm" variant="outline" onClick={onRemove} aria-label="Delete address">
                    <Trash2 className="h-4 w-4" />
                </Button>
            </div>
        </li>
    );
}

function AddressesHeader({ onAdd }: { onAdd: () => void }): ReactElement {
    return (
        <CardHeader className="flex-row items-center justify-between gap-3">
            <div>
                <CardTitle>Saved addresses</CardTitle>
                <CardDescription>Your pro uses these to find your home.</CardDescription>
            </div>
            <Button size="sm" onClick={onAdd}>
                <PlusCircle className="mr-1 h-4 w-4" /> Add address
            </Button>
        </CardHeader>
    );
}

function blankAddress(isFirst: boolean): Address {
    return { id: 0, line1: '', line2: '', city: '', state: '', zipcode: '', is_default: isFirst };
}

/** The customer's saved addresses. A link asking for an address, with none on file, opens the new one at once. */
export function AddressesTab({ initial, initialFocus }: { initial: Address[]; initialFocus: string }): ReactElement {
    const [addresses, setAddresses] = useState<Address[]>(initial);
    const [editing, setEditing] = useState<Address | null>(null);
    const [creating, setCreating] = useState(
        () => ['address', 'service_address'].includes(initialFocus) && initial.length === 0,
    );
    const { confirm, ConfirmDialog } = useConfirm();
    const close = (): void => {
        setEditing(null);
        setCreating(false);
    };

    const save = async (addr: Address): Promise<void> => {
        try {
            setAddresses(await saveAddress(addr, addresses));
            toast.success('Saved');
            close();
        } catch (err) {
            toast.error(errorText(err));
        }
    };

    const remove = async (a: Address): Promise<void> => {
        const ok = await confirm({
            title: 'Delete this address?',
            description: 'It will no longer be suggested when scheduling new services.',
            confirmLabel: 'Delete',
            variant: 'danger',
        });
        if (!ok) return;
        if (!(await removeAddress(a).catch(() => false))) {
            toast.error('We couldn’t remove the address. Try again.');
            return;
        }
        setAddresses((prev) => prev.filter((x) => x.id !== a.id));
        toast.success('Address removed');
    };

    return (
        <>
            <Card>
                <AddressesHeader
                    onAdd={() => {
                        setCreating(true);
                    }}
                />
                <CardContent>
                    {addresses.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No addresses on file yet.</p>
                    ) : (
                        <ul className="space-y-2">
                            {addresses.map((a) => (
                                <AddressRow
                                    key={a.id}
                                    a={a}
                                    onEdit={() => {
                                        setEditing(a);
                                    }}
                                    onRemove={() => void remove(a)}
                                />
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
            {(editing ?? creating) && (
                <AddressDialog
                    initial={editing ?? blankAddress(addresses.length === 0)}
                    onClose={close}
                    onSave={save}
                />
            )}
            {ConfirmDialog}
        </>
    );
}
