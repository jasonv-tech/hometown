import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconCreditCard } from '@/components/icons';
import { formatDollars } from '@/lib/formatters';
import { listItem, listStagger } from '@/lib/motion';

interface InvoiceLite {
    id: number;
    number: string;
    total: number | string;
    /** What is left to pay after a deposit or a part paid: the figure the pro reads. */
    owed?: number;
    due_at: string | null;
    status: string;
    company?: { id: number; name: string; logo_url?: string | null } | null;
}

interface Props {
    invoices: InvoiceLite[];
    total: number;
}

/**
 * OutstandingInvoicesBlock, alarm-tone tile that only renders when the user actually has unpaid invoices. Designed to
 * grab attention without alarming a user with a clean ledger.
 */
export function OutstandingInvoicesBlock({ invoices, total }: Props): ReactElement | null {
    if (invoices.length === 0) return null;
    return (
        <BentoTile col={{ base: 12, xl: 4 }} alarm>
            <div className="flex h-full flex-col gap-3">
                <Header count={invoices.length} />
                <Total amount={total} count={invoices.length} />
                <InvoiceList invoices={invoices} />
                {/* The pill above says it is owed; the way to pay is the portal's own button, not a second alarm. */}
                <Button asChild size="sm" className="h-8 gap-1.5">
                    <a href="/portal/client/invoices">
                        <IconCreditCard size={14} stroke={2} />
                        View invoices
                    </a>
                </Button>
            </div>
        </BentoTile>
    );
}

function Header({ count }: { count: number }) {
    return (
        <div className="flex items-center justify-between gap-2">
            <span className="badge-soft" data-tone="danger">
                <IconCreditCard size={10} stroke={2} />
                Outstanding
            </span>
            <p className="num-tabular text-[11px] font-semibold tracking-wider text-danger-ink uppercase">
                {count} invoice{count > 1 ? 's' : ''}
            </p>
        </div>
    );
}

function Total({ amount, count }: { amount: number; count: number }) {
    return (
        <div>
            <p className="num-tabular font-display text-3xl font-semibold tracking-tight text-foreground">
                {formatDollars(amount)}
            </p>
            <p className="mt-0.5 text-xs text-muted-foreground">
                Due across {count} {count > 1 ? 'invoices' : 'invoice'}
            </p>
        </div>
    );
}

function InvoiceList({ invoices }: { invoices: InvoiceLite[] }) {
    return (
        <motion.ul
            variants={listStagger}
            initial="hidden"
            animate="visible"
            className="flex-1 space-y-1.5 overflow-hidden"
        >
            {invoices.slice(0, 3).map((inv) => (
                <InvoiceRow key={inv.id} inv={inv} />
            ))}
        </motion.ul>
    );
}

function InvoiceRow({ inv }: { inv: InvoiceLite }) {
    const owed = inv.owed ?? Number(inv.total);
    return (
        <motion.li variants={listItem}>
            <a
                href={`/portal/client/invoices/${String(inv.id)}`}
                className="flex items-center justify-between gap-2 rounded-md border border-border/60 bg-card/70 px-2 py-1.5 text-xs transition-colors hover:bg-card"
            >
                <span className="min-w-0 truncate text-foreground">
                    {inv.company?.name ?? 'Contractor'} · {inv.number}
                </span>
                <span className="num-tabular shrink-0 text-foreground">
                    <span className="font-semibold">{formatDollars(owed)}</span>
                    {/* Part of it paid already: what is left, and of how much. */}
                    {owed < Number(inv.total) && (
                        <span className="text-muted-foreground"> of {formatDollars(Number(inv.total))}</span>
                    )}
                </span>
            </a>
        </motion.li>
    );
}
