import { useMemo, useState, type ReactElement } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ClientLite } from './invoiceTypes';
import type { NewInvoice } from './useNewInvoice';

const NOTE = 'rounded-lg border border-dashed border-border bg-muted/40 p-3 text-xs text-muted-foreground';

function ModeSwitch({ form }: { form: NewInvoice }): ReactElement {
    const tab = (mode: 'existing' | 'new', label: string) => (
        <button
            type="button"
            aria-pressed={form.clientMode === mode}
            onClick={() => {
                form.setClientMode(mode);
            }}
            className={`rounded-md px-2.5 py-1 font-medium transition-colors ${
                form.clientMode === mode
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:text-foreground'
            }`}
        >
            {label}
        </button>
    );
    return (
        <div className="flex items-center justify-between">
            <Label>Customer</Label>
            <div className="inline-flex rounded-lg border border-border bg-card p-0.5 text-xs">
                {tab('existing', 'Existing')}
                {tab('new', 'New customer')}
            </div>
        </div>
    );
}

function ClientList({ clients, form }: { clients: ClientLite[]; form: NewInvoice }): ReactElement {
    return (
        <ul className="max-h-52 divide-y divide-border overflow-y-auto rounded-lg border border-border">
            {clients.map((c) => {
                const active = String(c.id) === form.clientId;
                return (
                    <li key={c.id}>
                        <button
                            type="button"
                            onClick={() => {
                                form.setClientId(String(c.id));
                            }}
                            className={`flex w-full items-center justify-between gap-3 px-3 py-2 text-left transition-colors ${active ? 'bg-muted' : 'hover:bg-muted/40'}`}
                        >
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium text-foreground">{c.name || c.email}</p>
                                {c.email && c.name && (
                                    <p className="truncate text-xs text-muted-foreground">{c.email}</p>
                                )}
                            </div>
                            {active && <span className="text-foreground">✓</span>}
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}

function ExistingClient({ clients, form }: { clients: ClientLite[]; form: NewInvoice }): ReactElement {
    const [query, setQuery] = useState('');
    const shown = useMemo(() => {
        const q = query.trim().toLowerCase();
        const hits = q
            ? clients.filter((c) => c.name.toLowerCase().includes(q) || c.email.toLowerCase().includes(q))
            : clients;
        return hits.slice(0, 20);
    }, [clients, query]);
    const selected = clients.find((c) => String(c.id) === form.clientId);
    const addInstead = (): void => {
        form.setClientMode('new');
        form.setNewClient((p) => ({ ...p, email: query.includes('@') ? query : '' }));
    };

    return (
        <div className="space-y-2">
            <Input
                type="search"
                aria-label="Search customers"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                    form.setClientId('');
                }}
                placeholder={clients.length === 0 ? 'No customers yet' : 'Search by name or email…'}
            />
            {clients.length === 0 && (
                <div className={NOTE}>
                    You don't have any customers yet. Switch to{' '}
                    <strong className="text-foreground">New customer</strong> to add one.
                </div>
            )}
            {clients.length > 0 && shown.length === 0 && (
                <div className={NOTE}>
                    No match.{' '}
                    <button type="button" className="font-medium text-foreground hover:underline" onClick={addInstead}>
                        Add a new customer instead
                    </button>
                    .
                </div>
            )}
            {shown.length > 0 && <ClientList clients={shown} form={form} />}
            {selected && (
                <p className="text-xs text-muted-foreground">
                    Billing <span className="font-medium text-foreground">{selected.name || selected.email}</span>.
                </p>
            )}
        </div>
    );
}

function NewClientFields({ form }: { form: NewInvoice }): ReactElement {
    const { newClient, setNewClient } = form;
    const field = (
        key: keyof typeof newClient,
        label: ReactElement | string,
        extra: Record<string, unknown>,
        wide = false,
    ) => (
        <div className={wide ? 'space-y-1 sm:col-span-2' : 'space-y-1'}>
            <Label htmlFor={`nc-${key}`} className="text-xs">
                {label}
            </Label>
            <Input
                id={`nc-${key}`}
                {...extra}
                value={newClient[key]}
                onChange={(e) => {
                    setNewClient({ ...newClient, [key]: e.target.value });
                }}
            />
        </div>
    );
    return (
        <div className="space-y-3 rounded-lg border border-border bg-muted/30 p-3">
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {field('first_name', 'First name', { placeholder: 'Sarah' })}
                {field('last_name', 'Last name', { placeholder: 'Kim' })}
                {field(
                    'email',
                    <>
                        Email <span className="text-destructive">*</span>
                    </>,
                    { type: 'email', required: true, placeholder: 'sarah@example.com' },
                    true,
                )}
                {field('phone', 'Phone', { type: 'tel', placeholder: '+1 555 123 4567' }, true)}
            </div>
            <p className="text-xs text-muted-foreground">
                We email them the invoice with a link to the PDF, and set up a customer account for them.
            </p>
        </div>
    );
}

/** Who the invoice bills: someone on the pro's list, or a new customer by email. */
export function CustomerPicker({ clients, form }: { clients: ClientLite[]; form: NewInvoice }): ReactElement {
    return (
        <div className="space-y-2">
            <ModeSwitch form={form} />
            {form.clientMode === 'existing' ? (
                <ExistingClient clients={clients} form={form} />
            ) : (
                <NewClientFields form={form} />
            )}
        </div>
    );
}
