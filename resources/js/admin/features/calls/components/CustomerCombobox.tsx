import type { ReactElement } from 'react';
import * as React from 'react';
import { useQuery } from '@tanstack/react-query';
import { Check } from 'lucide-react';
import { useDebounceValue } from 'usehooks-ts';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { Button } from '@/admin/ui/button';
import { callsApi } from '@/admin/features/calls/api';

export interface CustomerMatch {
    id: number;
    first_name: string | null;
    last_name: string | null;
    email: string | null;
    phone: string | null;
    label: string;
}

/** The last four digits only, so the rep can read a number back without showing it all. */
export function maskPhone(phone: string | null): string {
    if (!phone) return '';
    const digits = phone.replace(/\D+/g, '');
    if (digits.length < 4) return phone;
    return `•••-•••-${digits.slice(-4)}`;
}

interface ComboboxProps {
    id: string;
    label: string;
    value: string;
    placeholder: string;
    type?: string;
    queryFor: 'name' | 'email';
    onChange: (value: string) => void;
    onPick: (match: CustomerMatch) => void;
    onConfirmNew?: () => void;
}

/** Accounts whose name or email has what was typed; searched once the rep pauses on two letters or more. */
function useMatches(value: string, queryFor: 'name' | 'email', focused: boolean) {
    const [debounced] = useDebounceValue(value, 300);
    const trimmed = debounced.trim();
    const { data: matches = [], isFetching } = useQuery({
        queryKey: ['call-search-customers', queryFor, trimmed],
        queryFn: () => callsApi.searchCustomers(trimmed),
        enabled: focused && trimmed.length >= 2,
        staleTime: 10_000,
    });
    const q = trimmed.toLowerCase();
    const filtered = matches.filter((m) =>
        (queryFor === 'email' ? (m.email ?? '') : m.label).toLowerCase().includes(q),
    );
    return { trimmed, filtered, isFetching };
}

function MatchRow({ match, onPick }: { match: CustomerMatch; onPick: () => void }): ReactElement {
    return (
        <button
            type="button"
            onMouseDown={(e) => {
                e.preventDefault();
                onPick();
            }}
            className="flex w-full items-center justify-between gap-3 border-b border-[hsl(var(--v2-border))] px-3 py-2 text-left text-sm last:border-b-0 hover:bg-[hsl(var(--v2-surface-2))]"
        >
            <div className="min-w-0 flex-1">
                <p className="truncate font-medium text-[hsl(var(--v2-fg))]">{match.label}</p>
                <p className="truncate text-xs text-[hsl(var(--v2-fg-muted))]">
                    {(match.email ?? maskPhone(match.phone)) || 'No email on file'}
                </p>
            </div>
            <span className="shrink-0 text-[10px] tracking-wide text-[hsl(var(--v2-fg-subtle))] uppercase">Attach</span>
        </button>
    );
}

export function CustomerCombobox(props: ComboboxProps): ReactElement {
    const { id, value, onChange, onPick, onConfirmNew } = props;
    const [focused, setFocused] = React.useState(false);
    // The search a pick closed; typing something else opens the list again.
    const [closedFor, setClosedFor] = React.useState<string | null>(null);
    const { trimmed, filtered, isFetching } = useMatches(value, props.queryFor, focused);
    const open = focused && trimmed.length >= 2 && closedFor !== trimmed;
    const showDropdown = open && (isFetching || filtered.length > 0);

    return (
        <div className="relative">
            <Label htmlFor={id}>{props.label}</Label>
            <div className="mt-1.5 flex gap-2">
                <Input
                    id={id}
                    type={props.type}
                    placeholder={props.placeholder}
                    value={value}
                    onChange={(e) => {
                        onChange(e.target.value);
                    }}
                    onFocus={() => {
                        setFocused(true);
                    }}
                    onBlur={() => {
                        // Delay so a click on a dropdown row fires first.
                        setTimeout(() => {
                            setFocused(false);
                        }, 150);
                    }}
                    autoComplete="off"
                />
                {onConfirmNew && value.trim().length >= 2 ? (
                    <Button
                        variant="secondary"
                        size="icon"
                        aria-label="Use this as a new customer"
                        title="Create a new customer with the value you typed"
                        onClick={onConfirmNew}
                    >
                        <Check className="size-4" />
                    </Button>
                ) : null}
            </div>
            {showDropdown ? (
                <div className="absolute top-full right-0 left-0 z-20 mt-1 max-h-64 overflow-y-auto rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] shadow-[var(--v2-shadow-md)]">
                    {isFetching && filtered.length === 0 ? (
                        <div className="px-3 py-2 text-xs text-[hsl(var(--v2-fg-muted))]">Searching…</div>
                    ) : null}
                    {filtered.map((m) => (
                        <MatchRow
                            key={m.id}
                            match={m}
                            onPick={() => {
                                onPick(m);
                                setClosedFor(trimmed);
                            }}
                        />
                    ))}
                </div>
            ) : null}
        </div>
    );
}
