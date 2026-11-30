import type { ReactElement } from 'react';
import type { ColumnDef } from '@tanstack/react-table';
import { Copy } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { formatDate } from '@/lib/formatters';
import type { InviteRow } from './types';

// Only an open link is worth copying. The row also had a "Resend invite"
// button that did nothing.
function InviteActions({ invite }: { invite: InviteRow }): ReactElement | null {
    if (invite.status !== 'pending') return null;

    const copy = () => {
        navigator.clipboard.writeText(linkFor(invite)).then(
            () => toast.success('Link copied.'),
            () => toast.error('We couldn’t copy the link. Try again.'),
        );
    };

    return (
        <Button variant="ghost" size="sm" className="h-11 gap-1.5 px-2 text-xs sm:h-8" onClick={copy}>
            <Copy className="h-3.5 w-3.5" />
            Copy link
        </Button>
    );
}

// The day it happened where the business is, the way every portal page dates things.
const fmtDate = (iso: string | null) => (iso ? formatDate(iso) : '—');

const linkFor = (invite: InviteRow) => invite.invite_url ?? `${window.location.origin}/invite/${invite.short_code}`;

/** A column hidden below the sm breakpoint; the customer cell carries it on a phone. */
const NOT_ON_A_PHONE = 'hidden sm:table-cell';

export const tableColumns: ColumnDef<InviteRow>[] = [
    {
        accessorKey: 'first_name',
        header: 'Customer',
        cell: ({ row }) => (
            <div>
                <p className="text-sm font-medium">
                    {row.original.customer_name || row.original.first_name || 'No name'}
                </p>
                {row.original.email ? <p className="text-xs text-muted-foreground">{row.original.email}</p> : null}
                {/* On a phone the other columns are hidden, and the pro sends links
            from there: the date, whether it was accepted, and the link go here. */}
                <p className="text-xs text-muted-foreground sm:hidden">Created {fmtDate(row.original.created_at)}</p>
                <div className="mt-1.5 flex items-center gap-2 sm:hidden">
                    <StatusBadge status={row.original.status} size="sm" />
                    <InviteActions invite={row.original} />
                </div>
            </div>
        ),
    },
    {
        accessorKey: 'created_at',
        header: 'Created',
        meta: { className: NOT_ON_A_PHONE },
        cell: ({ row }) => <span className="text-sm">{fmtDate(row.original.created_at)}</span>,
    },
    {
        accessorKey: 'short_code',
        header: 'Code',
        meta: { className: NOT_ON_A_PHONE },
        cell: ({ row }) => (
            <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">{row.original.short_code}</code>
        ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        meta: { className: NOT_ON_A_PHONE },
        cell: ({ row }) => <StatusBadge status={row.original.status} size="sm" />,
    },
    {
        id: 'actions',
        header: '',
        meta: { className: NOT_ON_A_PHONE },
        cell: ({ row }) => <InviteActions invite={row.original} />,
    },
];
