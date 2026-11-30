import { useState, useCallback, useRef, useEffect, useMemo, type ReactElement } from 'react';
import { Search, User, Plus, Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { customerName } from '@/lib/formatters';

/*  Types                                                              */

import type { RecentCustomer, CustomerData } from '@/web/components/quick-schedule/types';

/** A customer's initial, or the person icon when they are known only by a phone number. */
function CustomerInitial({
    customer,
    iconClassName,
}: {
    customer: { full_name?: string | null; email?: string | null };
    iconClassName: string;
}): ReactElement {
    const letter = (customer.full_name?.trim() ?? customer.email ?? '').charAt(0);
    return /\p{L}/u.test(letter) ? <>{letter.toUpperCase()}</> : <User className={iconClassName} aria-hidden />;
}

/** A name, email or number that has the search in it. */
function matchesSearch(c: RecentCustomer, term: string): boolean {
    return [c.full_name, c.email ?? '', c.phone_e164 ?? ''].some((field) => field.toLowerCase().includes(term));
}

function ResultRow({
    c,
    selected,
    onPick,
}: {
    c: RecentCustomer;
    selected: boolean;
    onPick: () => void;
}): ReactElement {
    return (
        <button
            type="button"
            className={cn(
                'flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-muted/50',
                selected && 'bg-muted ring-1 ring-ring/30',
            )}
            onClick={onPick}
        >
            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-muted text-sm font-semibold text-foreground">
                <CustomerInitial customer={c} iconClassName="h-4 w-4" />
            </div>
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm font-medium">{customerName(c) ?? 'Unnamed customer'}</p>
                <p className="truncate text-xs text-muted-foreground">{c.email ?? c.phone_e164 ?? 'No contact info'}</p>
            </div>
            {selected && <Check className="h-4 w-4 flex-shrink-0 text-foreground" />}
        </button>
    );
}

function RecentPicks({
    customers,
    selectedId,
    onPick,
}: {
    customers: RecentCustomer[];
    selectedId: number | null;
    onPick: (c: RecentCustomer) => void;
}): ReactElement {
    return (
        <div>
            <p className="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase">Recent customers</p>
            <div className="flex flex-wrap gap-2">
                {customers.slice(0, 8).map((c) => (
                    <button
                        type="button"
                        key={c.id}
                        onClick={() => {
                            onPick(c);
                        }}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition-colors',
                            selectedId === c.id
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-muted/50 hover:bg-muted',
                        )}
                    >
                        <span className="flex h-5 w-5 items-center justify-center rounded-full bg-background/50 text-[11px] font-bold">
                            <CustomerInitial customer={c} iconClassName="h-3 w-3" />
                        </span>
                        {customerName(c) ?? 'Unnamed customer'}
                    </button>
                ))}
            </div>
        </div>
    );
}

/** Typing waits a quarter second before it searches. */
function useDebounced(delayMs: number): [string, (value: string) => void] {
    const [value, setValue] = useState('');
    const timerRef = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    useEffect(
        () => () => {
            clearTimeout(timerRef.current);
        },
        [],
    );
    const set = useCallback(
        (next: string) => {
            clearTimeout(timerRef.current);
            timerRef.current = setTimeout(() => {
                setValue(next);
            }, delayMs);
        },
        [delayMs],
    );
    return [value, set];
}

function ExistingCustomer({ data, onChange, recentCustomers }: StepProps): ReactElement {
    const [searchTerm, search] = useDebounced(250);
    const term = searchTerm.trim().toLowerCase();
    const found = useMemo(
        () => (term ? recentCustomers.filter((c) => matchesSearch(c, term)) : []),
        [term, recentCustomers],
    );
    const pick = (c: RecentCustomer): void => {
        onChange({ existingId: c.id, name: c.full_name, email: c.email ?? '', phone: c.phone_e164 ?? '' });
    };
    return (
        <div className="space-y-4">
            <div>
                <Label htmlFor="customer-search">Search by name, email, or phone</Label>
                <div className="relative mt-1.5">
                    <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        id="customer-search"
                        placeholder="Type to search…"
                        className="pl-9"
                        onChange={(e) => {
                            search(e.target.value);
                        }}
                    />
                </div>
            </div>
            {term && found.length > 0 && (
                <div className="max-h-48 divide-y overflow-y-auto rounded-lg border">
                    {found.map((c) => (
                        <ResultRow
                            key={c.id}
                            c={c}
                            selected={data.existingId === c.id}
                            onPick={() => {
                                pick(c);
                            }}
                        />
                    ))}
                </div>
            )}
            {term && found.length === 0 && (
                <p className="py-4 text-center text-sm text-muted-foreground">No customers found.</p>
            )}
            {recentCustomers.length > 0 && !term && (
                <RecentPicks customers={recentCustomers} selectedId={data.existingId} onPick={pick} />
            )}
            {data.existingId !== null && (
                <div className="rounded-lg border border-success/20 bg-success/5 p-4">
                    <p className="text-sm font-medium text-success-ink">Selected: {data.name}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {data.email || data.phone || 'No contact info'}
                    </p>
                </div>
            )}
        </div>
    );
}

function NewCustomer({ data, onChange }: Omit<StepProps, 'recentCustomers'>): ReactElement {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
                <Label htmlFor="new-name">Full Name *</Label>
                <Input
                    id="new-name"
                    placeholder="e.g. Maria Lopez"
                    value={data.name}
                    className="mt-1.5"
                    onChange={(e) => {
                        onChange({ ...data, existingId: null, name: e.target.value });
                    }}
                />
            </div>
            <div>
                <Label htmlFor="new-email">Email</Label>
                <Input
                    id="new-email"
                    type="email"
                    placeholder="john@example.com"
                    value={data.email}
                    className="mt-1.5"
                    onChange={(e) => {
                        onChange({ ...data, email: e.target.value });
                    }}
                />
            </div>
            <div>
                <Label htmlFor="new-phone">Phone</Label>
                <Input
                    id="new-phone"
                    type="tel"
                    placeholder="(555) 123-4567"
                    value={data.phone}
                    className="mt-1.5"
                    onChange={(e) => {
                        onChange({ ...data, phone: e.target.value });
                    }}
                />
            </div>
        </div>
    );
}

interface StepProps {
    data: CustomerData;
    onChange: (d: CustomerData) => void;
    recentCustomers: RecentCustomer[];
}

/** Who the job is for: someone the pro already has, or a new customer. */
export function StepCustomer(props: StepProps): ReactElement {
    const [mode, setMode] = useState<'search' | 'new'>('search');
    return (
        <div className="space-y-3">
            <div className="flex gap-2">
                <Button
                    variant={mode === 'search' ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => {
                        setMode('search');
                    }}
                >
                    <Search className="mr-1.5 h-4 w-4" />
                    Existing customer
                </Button>
                <Button
                    variant={mode === 'new' ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => {
                        setMode('new');
                        props.onChange({ existingId: null, name: '', email: '', phone: '' });
                    }}
                >
                    <Plus className="mr-1.5 h-4 w-4" />
                    New customer
                </Button>
            </div>
            {mode === 'search' ? (
                <ExistingCustomer {...props} />
            ) : (
                <NewCustomer data={props.data} onChange={props.onChange} />
            )}
        </div>
    );
}
