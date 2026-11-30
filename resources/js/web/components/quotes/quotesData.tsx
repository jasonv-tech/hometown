import { StatusBadge } from '@/components/ui/StatusBadge';
import type { Columns } from '@/components/ui/data-table/columns';
import { customerName, formatDate as businessDate } from '@/lib/formatters';
import type { CrmQuote } from '@/types/crm';

export interface QuoteStats {
    draft: number;
    sent: number;
    approved: number;
    declined: number;
    total: number;
}

export interface QuoteFormData {
    /** Set when the pro came from a customer's page: the quote is for that customer. */
    customer_id?: number | undefined;
    customer_name: string;
    customer_email: string;
    service_type: string;
    description: string;
    amount: string;
    valid_days: string;
}

export interface PrefillCustomer {
    id: number;
    name: string;
    email: string | null;
}

export const EMPTY_FORM: QuoteFormData = {
    customer_name: '',
    customer_email: '',
    service_type: '',
    description: '',
    amount: '',
    valid_days: '30',
};

export const STATUS_FILTERS = [
    { value: '', label: 'All' },
    { value: 'draft', label: 'Draft' },
    // "Sent" includes the ones the customer opened; "Viewed" is those alone, as their badge says.
    { value: 'sent', label: 'Sent' },
    { value: 'viewed', label: 'Viewed' },
    { value: 'approved', label: 'Approved' },
    { value: 'declined', label: 'Declined' },
] as const;

function formatCents(cents: number | null): string {
    if (cents == null) return '—';
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(cents / 100);
}

const formatDate = (iso?: string | null): string => (iso ? businessDate(iso) : '—');

export const columns: Columns<CrmQuote> = [
    {
        accessorKey: 'number',
        header: 'Quote #',
        cell: ({ row }) => (
            <a
                href={`/portal/contractor/quotes/${String(row.original.id)}`}
                className="text-sm font-medium text-foreground hover:underline"
            >
                {row.original.number}
            </a>
        ),
    },
    {
        id: 'customer',
        header: 'Customer',
        cell: ({ row }) => (
            <span className="text-sm text-foreground">{customerName(row.original.customer) ?? '—'}</span>
        ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => <StatusBadge status={row.original.status} label={row.original.status_label} size="sm" />,
    },
    {
        accessorKey: 'total_cents',
        header: 'Total',
        meta: { className: 'text-right' },
        cell: ({ row }) => (
            <span className="text-sm font-medium tabular-nums">{formatCents(row.original.total_cents)}</span>
        ),
    },
    {
        accessorKey: 'deposit_cents',
        header: 'Deposit',
        meta: { className: 'text-right' },
        cell: ({ row }) => (
            <span className="text-sm text-muted-foreground">
                {row.original.deposit_cents ? formatCents(row.original.deposit_cents) : '—'}
            </span>
        ),
    },
    {
        accessorKey: 'created_at',
        header: 'Created',
        cell: ({ row }) => <span className="text-sm text-muted-foreground">{formatDate(row.original.created_at)}</span>,
    },
    {
        accessorKey: 'valid_until',
        header: 'Valid until',
        cell: ({ row }) => (
            <span className="text-sm text-muted-foreground">{formatDate(row.original.valid_until)}</span>
        ),
    },
];
