import * as React from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardContent } from '@/admin/ui/card';

interface Settlement {
    id: number;
    payer: string;
    payee: string;
    amount_cents: number;
    currency: string;
    status: string;
    method: string | null;
    due_at: string;
    settled_at: string | null;
}

const money = (cents: number, currency = 'USD'): string =>
    (cents / 100).toLocaleString('en-US', { style: 'currency', currency });

/** Referral commissions across the network, newest first. */
export default function ReferralsIndex({
    settlements,
    totals,
}: {
    settlements: Settlement[];
    totals: Record<string, number>;
}): React.ReactElement {
    return (
        <Shell title="Referrals" subtitle="Commissions pros owe each other for referred jobs.">
            <Head title="Referrals · Admin" />
            <div className="space-y-4">
                <div className="grid gap-3 sm:grid-cols-4">
                    {['due', 'paid', 'offline', 'void'].map((status) => (
                        <Card key={status}>
                            <CardContent className="p-4">
                                <p className="text-sm text-[hsl(var(--v2-fg-muted))] capitalize">{status}</p>
                                <p className="mt-1 text-xl font-semibold tabular-nums">{money(totals[status] ?? 0)}</p>
                            </CardContent>
                        </Card>
                    ))}
                </div>
                <Card>
                    <CardContent className="overflow-x-auto p-4">
                        <table className="w-full text-left text-sm">
                            <thead className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                <tr>
                                    <th className="pr-3 pb-2 font-medium">Pays</th>
                                    <th className="pr-3 pb-2 font-medium">Receives</th>
                                    <th className="pr-3 pb-2 font-medium">Amount</th>
                                    <th className="pr-3 pb-2 font-medium">State</th>
                                    <th className="pb-2 font-medium">Due</th>
                                </tr>
                            </thead>
                            <tbody>
                                {settlements.map((s) => (
                                    <tr key={s.id} className="border-t">
                                        <td className="py-2 pr-3">{s.payer}</td>
                                        <td className="py-2 pr-3">{s.payee}</td>
                                        <td className="py-2 pr-3 tabular-nums">{money(s.amount_cents, s.currency)}</td>
                                        <td className="py-2 pr-3">
                                            {s.status}
                                            {s.method !== null ? ` (${s.method})` : ''}
                                        </td>
                                        <td className="py-2 tabular-nums">{s.due_at}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </Shell>
    );
}
