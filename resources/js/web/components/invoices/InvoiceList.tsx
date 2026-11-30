import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { FileText, Filter } from 'lucide-react';
import type { ColumnDef } from '@tanstack/react-table';
import { Card, CardContent } from '@/components/ui/card';
import { DataTable } from '@/components/ui/DataTable';
import EmptyState from '@/components/ui/EmptyState';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { formatDollars } from '@/lib/formatters';
import { listItem, listStagger } from '@/lib/motion';
import { clientLabel, formatDate, type Invoice } from './invoiceTypes';

const href = (inv: Invoice): string => `/portal/contractor/invoices/${String(inv.id)}`;

const columns: ColumnDef<Invoice>[] = [
    {
        accessorKey: 'number',
        header: 'Invoice',
        cell: ({ row }) => (
            <div className="min-w-0">
                <a href={href(row.original)} className="text-sm font-medium text-foreground hover:underline">
                    {row.original.number}
                </a>
                {row.original.client && (
                    <p className="truncate text-xs text-muted-foreground">
                        {row.original.client.first_name} {row.original.client.last_name}
                    </p>
                )}
            </div>
        ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => <StatusBadge status={row.original.status} size="sm" />,
    },
    {
        accessorKey: 'issued_at',
        header: 'Issued',
        cell: ({ row }) => <span className="text-sm text-muted-foreground">{formatDate(row.original.issued_at)}</span>,
    },
    {
        accessorKey: 'due_at',
        header: 'Due',
        cell: ({ row }) => <span className="text-sm text-muted-foreground">{formatDate(row.original.due_at)}</span>,
    },
    {
        accessorKey: 'total',
        header: 'Total',
        meta: { className: 'text-right' },
        cell: ({ row }) => (
            <span className="text-sm font-medium tabular-nums">
                {formatDollars(row.original.total, row.original.currency)}
            </span>
        ),
    },
];

function StatusFilter({
    value,
    onChange,
    className,
}: {
    value: string;
    onChange: (v: string) => void;
    className: string;
}): ReactElement {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger className={className} aria-label="Filter by status">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="all">All statuses</SelectItem>
                <SelectItem value="draft">Draft</SelectItem>
                <SelectItem value="issued">Issued</SelectItem>
                <SelectItem value="paid">Paid</SelectItem>
                <SelectItem value="void">Void</SelectItem>
            </SelectContent>
        </Select>
    );
}

function InvoiceCard({ inv }: { inv: Invoice }): ReactElement {
    return (
        <a href={href(inv)} className="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50">
            <div className="min-w-0 flex-1 space-y-0.5">
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-sm font-medium text-foreground">{inv.number}</p>
                    <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">
                        {formatDollars(inv.total, inv.currency)}
                    </p>
                </div>
                <div className="flex items-center justify-between gap-2">
                    <p className="truncate text-xs text-muted-foreground">{clientLabel(inv)}</p>
                    <StatusBadge status={inv.status} size="sm" className="shrink-0" />
                </div>
            </div>
        </a>
    );
}

/** Cards on a phone, a table from md up; both filtered by status. */
export function InvoiceList({
    invoices,
    shown,
    status,
    setStatus,
}: {
    invoices: Invoice[];
    shown: Invoice[];
    status: string;
    setStatus: (s: string) => void;
}): ReactElement {
    const empty =
        invoices.length === 0
            ? { title: 'No invoices yet', description: 'Choose New invoice to bill a customer.' }
            : { title: 'No invoices with this status', description: 'Pick another status to see the rest.' };
    return (
        <motion.div variants={listStagger} initial="hidden" animate="visible">
            <motion.div variants={listItem} className="md:hidden">
                <div className="mb-3 flex items-center gap-2">
                    <Filter className="h-4 w-4 shrink-0 text-muted-foreground" />
                    <StatusFilter value={status} onChange={setStatus} className="flex-1" />
                </div>
                {shown.length === 0 ? (
                    <EmptyState
                        icon={<FileText className="h-6 w-6" />}
                        title={empty.title}
                        description={empty.description}
                    />
                ) : (
                    <Card className="overflow-hidden">
                        <CardContent className="divide-y divide-border p-0">
                            {shown.map((inv) => (
                                <InvoiceCard key={inv.id} inv={inv} />
                            ))}
                        </CardContent>
                    </Card>
                )}
            </motion.div>
            <motion.div variants={listItem} className="hidden md:block">
                <DataTable
                    columns={columns}
                    data={shown}
                    onRowClick={(row) => {
                        window.location.href = href(row);
                    }}
                    searchPlaceholder="Search invoice number…"
                    rightActions={
                        <div className="flex items-center gap-2">
                            <Filter className="h-4 w-4 text-muted-foreground" />
                            <StatusFilter value={status} onChange={setStatus} className="w-[140px]" />
                        </div>
                    }
                    emptyTitle={empty.title}
                    emptyDescription={empty.description}
                    emptyIcon={<FileText className="h-6 w-6" />}
                />
            </motion.div>
        </motion.div>
    );
}
