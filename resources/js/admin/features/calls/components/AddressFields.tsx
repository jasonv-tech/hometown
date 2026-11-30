import type { ReactElement } from 'react';
import { Home } from 'lucide-react';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { Badge } from '@/admin/ui/badge';
import { useCallStore } from '@/admin/features/calls/store';
import type { CustomerAddress } from '@/admin/features/calls/types';

/** Street, city and state, typed by the rep. */
export function AddressFields(): ReactElement {
    const street = useCallStore((s) => s.street);
    const city = useCallStore((s) => s.city);
    const stateCode = useCallStore((s) => s.state);
    const setContact = useCallStore((s) => s.setContact);
    return (
        <>
            <div>
                <Label htmlFor="street">Street</Label>
                <Input
                    id="street"
                    placeholder="123 Main St"
                    value={street}
                    onChange={(e) => {
                        setContact({ street: e.target.value });
                    }}
                />
            </div>
            <div className="grid grid-cols-2 gap-3">
                <div>
                    <Label htmlFor="city">City</Label>
                    <Input
                        id="city"
                        value={city}
                        onChange={(e) => {
                            setContact({ city: e.target.value });
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="state">State</Label>
                    <Input
                        id="state"
                        maxLength={2}
                        value={stateCode}
                        onChange={(e) => {
                            setContact({ state: e.target.value.toUpperCase() });
                        }}
                    />
                </div>
            </div>
        </>
    );
}

const PICKED =
    'flex w-full items-start gap-2 rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3 text-left';
const UNPICKED =
    'flex w-full items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-3 text-left hover:border-[hsl(var(--v2-border-strong))]';

export function SavedAddress({
    address: a,
    selected,
    onSelect,
}: {
    address: CustomerAddress;
    selected: boolean;
    onSelect: () => void;
}): ReactElement {
    const tail = [[a.city, a.state].filter(Boolean).join(', '), a.zipcode].filter(Boolean).join(' ');
    return (
        <button type="button" onClick={onSelect} className={selected ? PICKED : UNPICKED}>
            <Home className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-fg-muted))]" />
            <div className="flex-1 text-sm">
                <div className="flex items-center gap-2">
                    {a.label ? <span className="font-medium text-[hsl(var(--v2-fg))]">{a.label}</span> : null}
                    {a.is_default ? <Badge tone="primary">Default</Badge> : null}
                    {selected ? <Badge tone="success">Selected</Badge> : null}
                </div>
                <p className="text-[hsl(var(--v2-fg))]">{a.line1 || '—'}</p>
                {tail ? <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{tail}</p> : null}
            </div>
        </button>
    );
}
