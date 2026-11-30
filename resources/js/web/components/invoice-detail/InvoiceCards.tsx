import type { ReactElement } from 'react';
import { useState } from 'react';
import { CheckCircle2, XCircle, User as UserIcon } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { listItem, listStagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { currency, formatDate, statusBorderColor, type Invoice } from './invoiceDetail';

export function LineItemsCard({ invoice }: { invoice: Invoice }): ReactElement {
    return (
        <Card className={cn('border-l-4 shadow-sm', statusBorderColor(invoice.status))}>
            <CardHeader className="flex flex-row items-center justify-between space-y-0">
                <div>
                    <CardTitle className="text-base font-semibold">Line items</CardTitle>
                    <CardDescription>What the customer is billed for</CardDescription>
                </div>
                <StatusBadge status={invoice.status} />
            </CardHeader>
            <CardContent className="p-0">
                <table className="w-full text-sm">
                    <thead className="bg-muted/40">
                        <tr>
                            <th className="px-4 py-2.5 text-left text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Description
                            </th>
                            <th className="px-4 py-2.5 text-right text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Qty
                            </th>
                            <th className="px-4 py-2.5 text-right text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Unit
                            </th>
                            <th className="px-4 py-2.5 text-right text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Amount
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {invoice.items.map((it) => (
                            <tr key={it.id} className="border-t border-border transition-colors hover:bg-muted/50">
                                <td className="px-6 py-4">{it.description}</td>
                                <td className="px-6 py-4 text-right">{it.quantity}</td>
                                <td className="px-6 py-4 text-right">{currency(it.unit_price, invoice.currency)}</td>
                                <td className="px-6 py-4 text-right font-medium">
                                    {currency(it.amount, invoice.currency)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                <div className="flex flex-col items-end gap-1 border-t border-border p-4">
                    <div className="flex w-64 justify-between text-sm text-muted-foreground">
                        <span>Subtotal</span>
                        <span>{currency(invoice.subtotal, invoice.currency)}</span>
                    </div>
                    {invoice.tax > 0 ? (
                        <div className="flex w-64 justify-between text-sm text-muted-foreground">
                            <span>Tax</span>
                            <span>{currency(invoice.tax, invoice.currency)}</span>
                        </div>
                    ) : null}
                    <div className="mt-2 flex w-64 justify-between border-t border-border pt-2 text-base font-semibold">
                        <span>Total</span>
                        <span>{currency(invoice.total, invoice.currency)}</span>
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}

export function ClientCard({
    client,
    clientName,
}: {
    client: NonNullable<Invoice['client']>;
    clientName: string;
}): ReactElement {
    return (
        <Card className="border-l-4 border-l-success shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Customer</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2">
                <div className="flex items-center gap-3 rounded-lg px-6 py-4 transition-colors hover:bg-muted/50">
                    <UserIcon className="h-4 w-4 text-muted-foreground" />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-medium">{clientName}</p>
                        {client.email ? <p className="truncate text-xs text-muted-foreground">{client.email}</p> : null}
                    </div>
                </div>
            </CardContent>
        </Card>
    );
}

export function ActionsCard({
    invoice,
    busy,
    onAction,
}: {
    invoice: Invoice;
    busy: boolean;
    onAction: (action: 'mark-paid' | 'void') => void;
}): ReactElement {
    const terminal = invoice.status === 'paid' || invoice.status === 'void';
    return (
        <Card className="shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Actions</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2">
                {!terminal ? (
                    <Button
                        className="w-full"
                        loading={busy}
                        onClick={() => {
                            onAction('mark-paid');
                        }}
                    >
                        <CheckCircle2 className="h-4 w-4" />
                        Mark as paid
                    </Button>
                ) : null}
                {!terminal ? (
                    <Button
                        variant="outline"
                        className="w-full"
                        onClick={() => {
                            onAction('void');
                        }}
                    >
                        <XCircle className="h-4 w-4" />
                        Void
                    </Button>
                ) : null}
                <Button variant="outline" className="w-full" asChild>
                    <a href={`/portal/contractor/invoices/${String(invoice.id)}/pdf`}>Download PDF</a>
                </Button>
            </CardContent>
        </Card>
    );
}

function Row({
    label,
    value,
    highlight,
}: {
    label: string;
    value: string;
    highlight?: 'emerald' | 'amber' | 'rose' | undefined;
}): ReactElement {
    return (
        <div
            className={cn(
                'flex items-center justify-between rounded-lg px-3 py-2 transition-colors',
                highlight === 'emerald' && 'bg-success/10',
                highlight === 'amber' && 'bg-muted',
                highlight === 'rose' && 'bg-destructive/10',
            )}
        >
            <span className="text-muted-foreground">{label}</span>
            <span
                className={cn(
                    'font-medium',
                    highlight === 'emerald' && 'text-success-ink',
                    highlight === 'amber' && 'text-warning-ink',
                    highlight === 'rose' && 'text-danger-ink',
                    !highlight && 'text-foreground',
                )}
            >
                {value}
            </span>
        </div>
    );
}

/** An unpaid invoice's due date: red once it has passed, amber before. */
function dueLook(invoice: Invoice, now: number): 'rose' | 'amber' | undefined {
    if (invoice.paid_at || !invoice.due_at) return undefined;
    return new Date(invoice.due_at).getTime() < now ? 'rose' : 'amber';
}

export function TimelineCard({ invoice }: { invoice: Invoice }): ReactElement {
    const [now] = useState(() => Date.now());
    return (
        <Card className={cn('border-l-4 shadow-sm', statusBorderColor(invoice.status))}>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Timeline</CardTitle>
            </CardHeader>
            <CardContent>
                <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-2 text-sm">
                    <motion.div variants={listItem}>
                        <Row label="Issued" value={formatDate(invoice.issued_at)} />
                    </motion.div>
                    <motion.div variants={listItem}>
                        <Row label="Due" value={formatDate(invoice.due_at)} highlight={dueLook(invoice, now)} />
                    </motion.div>
                    {invoice.paid_at ? (
                        <motion.div variants={listItem}>
                            <Row label="Paid" value={formatDate(invoice.paid_at)} highlight="emerald" />
                        </motion.div>
                    ) : null}
                </motion.div>
            </CardContent>
        </Card>
    );
}
