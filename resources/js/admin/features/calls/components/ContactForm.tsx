import type { ReactElement } from 'react';
import * as React from 'react';
import { UserCheck, UserPlus, X } from 'lucide-react';
import { toast } from 'sonner';
import { Label } from '@/admin/ui/label';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { callsApi } from '@/admin/features/calls/api';
import { useCallStore } from '@/admin/features/calls/store';
import type { CustomerLookup } from '@/admin/features/calls/types';
import { AddressFields, SavedAddress } from './AddressFields';
import { CustomerCombobox, maskPhone, type CustomerMatch } from './CustomerCombobox';

type Customer = NonNullable<CustomerLookup['customer']>;

function LinkedBanner({ customer, onUnlink }: { customer: Customer; onUnlink: () => void }): ReactElement {
    const history = useCallStore((s) => s.customerHistory);
    return (
        <div className="flex items-start gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-success))] bg-[hsl(var(--v2-success-soft))] p-3">
            <UserCheck className="mt-0.5 size-5 shrink-0 text-[hsl(var(--v2-success-fg))]" />
            <div className="flex-1">
                <p className="text-sm font-semibold text-[hsl(var(--v2-fg))]">
                    Linked to {customer.first_name} {customer.last_name}
                </p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{customer.email}</p>
                {history ? (
                    <div className="mt-1 flex items-center gap-2">
                        <Badge tone="success">{history.appointments_count} past jobs</Badge>
                    </div>
                ) : null}
            </div>
            <Button variant="ghost" size="icon-sm" aria-label="Unlink and create new" onClick={onUnlink}>
                <X className="size-4" />
            </Button>
        </div>
    );
}

/** The account's saved addresses to pick from, or the way out to type a new one. */
function SavedAddresses({ onUseNew }: { onUseNew: () => void }): ReactElement {
    const addresses = useCallStore((s) => s.customerAddresses);
    const selectedAddressId = useCallStore((s) => s.selectedAddressId);
    const selectAddress = useCallStore((s) => s.selectAddress);
    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between">
                <Label>Saved addresses ({addresses.length})</Label>
                <button type="button" onClick={onUseNew} className="text-xs text-[hsl(var(--v2-fg))] hover:underline">
                    + Use a different address
                </button>
            </div>
            <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">
                {addresses.length > 1
                    ? 'Ask the customer which one to use. Click to select.'
                    : 'This is their address on file. Click to confirm, or add a different one above.'}
            </p>
            <div className="space-y-1.5">
                {addresses.map((a) => (
                    <SavedAddress
                        key={a.id}
                        address={a}
                        selected={a.id === selectedAddressId}
                        onSelect={() => {
                            selectAddress(a.id);
                        }}
                    />
                ))}
            </div>
        </div>
    );
}

function NewAddressNote({ hasSaved, onBack }: { hasSaved: boolean; onBack: () => void }): ReactElement {
    if (!hasSaved) {
        return (
            <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">
                No address on file. Enter one below and it'll be saved to their profile.
            </p>
        );
    }
    return (
        <div className="flex items-center justify-between rounded-[var(--v2-radius-md)] border border-dashed border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] px-3 py-2 text-xs">
            <span className="text-[hsl(var(--v2-fg-muted))]">
                Entering a new address. It'll be saved to their profile.
            </span>
            <button type="button" onClick={onBack} className="text-[hsl(var(--v2-fg))] hover:underline">
                Cancel
            </button>
        </div>
    );
}

function LinkedCustomer({ customer }: { customer: Customer }): ReactElement {
    const addresses = useCallStore((s) => s.customerAddresses);
    const setCustomer = useCallStore((s) => s.setCustomer);
    const setContact = useCallStore((s) => s.setContact);
    const selectAddress = useCallStore((s) => s.selectAddress);
    const [useNewAddress, setUseNewAddress] = React.useState(false);

    const unlink = (): void => {
        setCustomer({ customer: null, history: null, addresses: [] });
        setContact({ contactName: '', contactEmail: '' });
    };
    const typeNew = (): void => {
        setUseNewAddress(true);
        selectAddress(null);
        setContact({ street: '', city: '', state: '' });
    };
    const backToSaved = (): void => {
        setUseNewAddress(false);
        const preferred = addresses.find((a) => a.is_default) ?? addresses[0];
        if (preferred) selectAddress(preferred.id);
    };

    return (
        <div className="space-y-3">
            <LinkedBanner customer={customer} onUnlink={unlink} />
            {addresses.length > 0 && !useNewAddress ? (
                <SavedAddresses onUseNew={typeNew} />
            ) : (
                <>
                    <NewAddressNote hasSaved={addresses.length > 0} onBack={backToSaved} />
                    <AddressFields />
                </>
            )}
        </div>
    );
}

/** Attaches a found account with its phone and every saved address, so the rep can read them back on the call. */
async function attach(match: CustomerMatch, setCustomer: (lookup: CustomerLookup) => void): Promise<void> {
    try {
        setCustomer(await callsApi.lookupById(match.id));
    } catch {
        // Fallback: attach what little the search result has.
        setCustomer({
            customer: {
                id: match.id,
                first_name: match.first_name ?? '',
                last_name: match.last_name ?? '',
                email: match.email ?? '',
                phone: match.phone,
                phone_masked: maskPhone(match.phone),
                profile_picture: null,
            },
            history: null,
            addresses: [],
        });
        toast.warning('Attached the account, but could not load their saved addresses.');
    }
}

function NewCustomer(): ReactElement {
    const contactName = useCallStore((s) => s.contactName);
    const contactEmail = useCallStore((s) => s.contactEmail);
    const setContact = useCallStore((s) => s.setContact);
    const setCustomer = useCallStore((s) => s.setCustomer);
    const [confirmedNew, setConfirmedNew] = React.useState(false);
    const pick = (m: CustomerMatch): void => {
        void attach(m, setCustomer);
    };

    return (
        <div className="space-y-3">
            <div className="flex items-start gap-3 rounded-[var(--v2-radius-md)] border border-dashed border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] p-3">
                <UserPlus className="mt-0.5 size-5 shrink-0 text-[hsl(var(--v2-fg-muted))]" />
                <div>
                    <p className="text-sm font-semibold text-[hsl(var(--v2-fg))]">
                        {confirmedNew ? 'Creating new account' : 'Type to find or create'}
                    </p>
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        Start typing a name or email to see matches below. Click one to attach, or hit the check icon to
                        create a new account with the value you typed.
                    </p>
                </div>
            </div>
            <CustomerCombobox
                id="name"
                label="Customer name"
                placeholder="Jane Doe"
                value={contactName}
                queryFor="name"
                onChange={(v) => {
                    setContact({ contactName: v });
                    setConfirmedNew(false);
                }}
                onPick={pick}
                onConfirmNew={() => {
                    setConfirmedNew(true);
                }}
            />
            <CustomerCombobox
                id="email"
                label="Email (optional)"
                type="email"
                placeholder="jane@example.com"
                value={contactEmail}
                queryFor="email"
                onChange={(v) => {
                    setContact({ contactEmail: v });
                    setConfirmedNew(false);
                }}
                onPick={pick}
            />
            <AddressFields />
        </div>
    );
}

export function ContactForm(): ReactElement {
    const customer = useCallStore((s) => s.customer);
    // Keyed by the account, so linking another one starts on its saved addresses.
    return customer ? <LinkedCustomer key={customer.id} customer={customer} /> : <NewCustomer />;
}
