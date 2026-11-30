import type { ReactElement, ReactNode } from 'react';
import { ArrowRightLeft, Banknote, Building2, CircleDollarSign, CreditCard } from 'lucide-react';
import type { Columns } from '@/components/ui/data-table/columns';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { cn } from '@/lib/utils';
import { formatDollars, formatDate as businessDate } from '@/lib/formatters';

export interface PaymentRow {
    id: number;
    amount_cents: number;
    currency: string;
    status: string;
    payment_type: string | null;
    provider: string;
    method_brand: string | null;
    method_last4: string | null;
    customer_name: string | null;
    check_number: string | null;
    processed_at: string | null;
    created_at: string | null;
}

export interface Stats {
    total_revenue_cents: number;
    this_month_cents: number;
    count: number;
}

export interface StripeAccount {
    account_id: string;
    charges_enabled: boolean;
    payouts_enabled: boolean;
}

/** An invoice still owed, as PaymentsController sends it. */
export interface OpenInvoice {
    id: number;
    number: string;
    customer_name: string | null;
    total: number;
    /** Still owed after any partial payment. */
    balance: number;
}

export const NO_INVOICES: OpenInvoice[] = [];
const providerLabel: Record<string, string | undefined> = {
    stripe: 'Card',
    cash: 'Cash',
    check: 'Check',
    transfer: 'Transfer',
    other: 'Other',
    manual: 'Manual',
};

const providerIcon: Record<string, ReactNode | undefined> = {
    stripe: <CreditCard className="h-4 w-4" />,
    cash: <Banknote className="h-4 w-4" />,
    check: <Building2 className="h-4 w-4" />,
    transfer: <ArrowRightLeft className="h-4 w-4" />,
    other: <CircleDollarSign className="h-4 w-4" />,
    manual: <CircleDollarSign className="h-4 w-4" />,
};

const fmtDate = (iso: string | null): string => (iso ? businessDate(iso) : '—');

/** How the money came: a refund goes back the way it came, and the status says it is a refund. */
function MethodCell({ payment }: { payment: PaymentRow }): ReactElement {
    const p = payment.provider || 'manual';
    return (
        <span className="inline-flex items-center gap-1.5 text-sm">
            {providerIcon[p] ?? providerIcon['manual']}
            {providerLabel[p] ?? p}
            {payment.check_number ? <span className="text-muted-foreground">#{payment.check_number}</span> : null}
            {payment.method_last4 ? <span className="text-muted-foreground">****{payment.method_last4}</span> : null}
        </span>
    );
}

export const columns: Columns<PaymentRow> = [
    {
        accessorKey: 'created_at',
        header: 'Date',
        cell: ({ row }) => <span className="text-sm">{fmtDate(row.original.created_at)}</span>,
    },
    {
        accessorKey: 'customer_name',
        header: 'Customer',
        cell: ({ row }) => <span className="text-sm font-medium">{row.original.customer_name || '—'}</span>,
    },
    {
        accessorKey: 'amount_cents',
        header: 'Amount',
        meta: { className: 'text-right' },
        cell: ({ row }) => (
            <span
                className={cn(
                    'text-sm font-semibold tabular-nums',
                    row.original.amount_cents < 0 && 'text-muted-foreground',
                )}
            >
                {formatDollars(row.original.amount_cents / 100, row.original.currency)}
            </span>
        ),
    },
    {
        accessorKey: 'provider',
        header: 'Method',
        cell: ({ row }) => <MethodCell payment={row.original} />,
    },
    {
        accessorKey: 'status',
        header: 'Status',
        // A refund row is money going back: never a green "Succeeded".
        cell: ({ row }) =>
            row.original.payment_type === 'refund' ? (
                <StatusBadge status="refunded" label="Refund" size="sm" />
            ) : (
                <StatusBadge status={row.original.status} size="sm" />
            ),
    },
];
