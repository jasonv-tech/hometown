import type { ReactElement } from 'react';
import { useState } from 'react';
import { ArrowDownLeft, ArrowUpRight, Coins } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { settle } from './requests';
import type { Settlement } from './types';

/** A day as a US pro reads it: Nov 3, 2026. */
const dayOf = (iso: string): string =>
    new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

const money = (cents: number, currency: string): string =>
    (cents / 100).toLocaleString('en-US', { style: 'currency', currency });

/** Where a commission stands, in the words a pro uses. */
function stateOf(row: Settlement): { label: string; className: string } {
    switch (row.status) {
        case 'due':
            return { label: `Due ${dayOf(row.due_at)}`, className: 'border-amber-500/30 bg-amber-50 text-amber-900' };
        case 'pending':
            return { label: 'Card payment started', className: 'border-amber-500/30 bg-amber-50 text-amber-900' };
        case 'paid':
            return { label: 'Paid', className: 'border-emerald-600/20 bg-emerald-50 text-emerald-800' };
        case 'offline':
            return { label: 'Paid directly', className: 'border-emerald-600/20 bg-emerald-50 text-emerald-800' };
        default:
            return { label: 'Cancelled', className: 'border-border bg-muted text-muted-foreground' };
    }
}

function SettlementRow({ row, onSettle }: { row: Settlement; onSettle: (method: 'stripe' | 'offline') => void }): ReactElement {
    const open = row.status === 'due' || row.status === 'pending';
    const state = stateOf(row);
    const Direction = row.owe ? ArrowUpRight : ArrowDownLeft;
    return (
        <li className="flex flex-wrap items-center gap-4 px-5 py-4">
            <span
                className={cn(
                    'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                    row.owe ? 'bg-muted text-foreground' : 'bg-emerald-50 text-emerald-700',
                )}
            >
                <Direction className="h-5 w-5" aria-hidden="true" />
            </span>
            <div className="min-w-0 flex-1">
                <p className="text-sm font-semibold tabular-nums">
                    {money(row.amount_cents, row.currency)} {row.owe ? 'you owe' : 'owed to you'}
                </p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                    {row.owe
                        ? 'The referrer gets it once you pay. Paid them another way? They mark it paid.'
                        : 'The pro who did the job pays it. If they paid you directly, mark it paid.'}
                </p>
            </div>
            <span className={cn('rounded-full border px-2.5 py-1 text-xs font-semibold', state.className)}>{state.label}</span>
            {open ? (
                <Button
                    size="sm"
                    variant={row.owe ? 'default' : 'outline'}
                    onClick={() => {
                        onSettle(row.owe ? 'stripe' : 'offline');
                    }}
                >
                    {row.owe ? 'Pay by card' : 'They paid me'}
                </Button>
            ) : null}
        </li>
    );
}

/** The commissions of referred jobs: what the pro owes, paid by card, and what the pro is owed, confirmed when it arrives. */
export function Commissions({ settlements }: { settlements: Settlement[] }): ReactElement {
    const [rows, setRows] = useState(settlements);
    const pay = async (row: Settlement, method: 'stripe' | 'offline'): Promise<void> => {
        const result = await settle(row.id, method);
        if ('url' in result) window.location.assign(result.url);
        else if ('error' in result) toast.error(result.error);
        else setRows((prev) => prev.map((r) => (r.id === row.id ? { ...r, status: result.status ?? r.status } : r)));
    };
    const openOf = (owe: boolean): number =>
        rows.filter((r) => r.owe === owe && (r.status === 'due' || r.status === 'pending')).reduce((sum, r) => sum + r.amount_cents, 0);
    const currency = rows[0]?.currency ?? 'USD';

    if (rows.length === 0) {
        return (
            <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-muted">
                    <Coins className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                </span>
                <p className="mt-3 text-sm font-semibold">No commissions yet</p>
                <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                    When a job you passed is paid, the commission you agreed on shows here.
                </p>
            </div>
        );
    }

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div className="rounded-xl border border-border bg-card p-4">
                    <p className="text-xs text-muted-foreground">Owed to you</p>
                    <p className="mt-1 text-2xl font-semibold tabular-nums">{money(openOf(false), currency)}</p>
                </div>
                <div className="rounded-xl border border-border bg-card p-4">
                    <p className="text-xs text-muted-foreground">You owe</p>
                    <p className="mt-1 text-2xl font-semibold tabular-nums">{money(openOf(true), currency)}</p>
                </div>
            </div>
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {rows.map((row) => (
                    <SettlementRow
                        key={row.id}
                        row={row}
                        onSettle={(method) => {
                            void pay(row, method);
                        }}
                    />
                ))}
            </ul>
        </div>
    );
}
