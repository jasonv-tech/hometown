import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Copy } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { formatRelative } from '@/admin/lib/formatters';

interface Address {
    id: number;
    label: string | null;
    line1: string;
    line2: string | null;
    city: string | null;
    state: string | null;
    zipcode: string | null;
    addressable: { id: number; first_name: string; last_name: string; email: string } | null;
    created_at: string;
}

interface Props {
    addresses: { data: Address[]; meta: { current_page: number; last_page: number; per_page: number; total: number } };
}

/** "Ocean Springs, MS 39564": the ZIP follows the state, with no comma. */
function place(a: Address): string {
    return [a.city, [a.state, a.zipcode].filter(Boolean).join(' ')].filter(Boolean).join(', ');
}

function fullAddress(a: Address): string {
    return [a.line1, a.line2, place(a)].filter(Boolean).join(', ');
}

function copyAddress(a: Address): void {
    navigator.clipboard.writeText(fullAddress(a)).then(
        () => toast.success('Address copied'),
        () => toast.error('The browser didn’t allow copying. Select the address and copy it.'),
    );
}

const COLUMNS: Column<Address>[] = [
    {
        key: 'customer',
        header: 'Customer',
        render: (a) =>
            a.addressable ? (
                <Link
                    href={`/dashboard/v2/users/${String(a.addressable.id)}`}
                    className="font-medium text-[hsl(var(--v2-fg))] hover:underline"
                >
                    {a.addressable.first_name} {a.addressable.last_name}
                </Link>
            ) : (
                <span className="text-[hsl(var(--v2-fg-muted))]">—</span>
            ),
        csv: (a) => (a.addressable ? `${a.addressable.first_name} ${a.addressable.last_name}` : ''),
    },
    {
        key: 'label',
        header: 'Label',
        render: (a) =>
            a.label ? <Badge tone="info">{a.label}</Badge> : <span className="text-[hsl(var(--v2-fg-muted))]">—</span>,
    },
    {
        key: 'address',
        header: 'Address',
        render: (a) => (
            <div className="flex items-center gap-2">
                <span className="text-sm">
                    {a.line1 ? (
                        `${a.line1}${a.line2 ? `, ${a.line2}` : ''}`
                    ) : (
                        <span className="text-[hsl(var(--v2-fg-muted))]">—</span>
                    )}
                </span>
            </div>
        ),
        csv: (a) => (a.line2 ? `${a.line1}, ${a.line2}` : a.line1),
    },
    {
        key: 'location',
        header: 'City / State / ZIP',
        render: (a) => <span className="text-sm">{place(a) || '—'}</span>,
        csv: (a) => place(a),
    },
    {
        key: 'added',
        header: 'Added',
        align: 'right',
        render: (a) => <span className="text-[hsl(var(--v2-fg-muted))]">{formatRelative(a.created_at)}</span>,
    },
    {
        key: 'copy',
        header: '',
        align: 'right',
        render: (a) => (
            <Button
                size="sm"
                variant="ghost"
                onClick={() => {
                    copyAddress(a);
                }}
                title="Copy full address"
            >
                <Copy className="size-3.5" />
                {/* On a phone the button has the card's width: an icon alone there read as nothing. */}
                <span className="sr-only max-sm:not-sr-only">Copy address</span>
            </Button>
        ),
    },
];

export default function ClientAddressesIndex({ addresses }: Props): ReactElement {
    return (
        <>
            <Head title="Customer addresses" />
            <Shell breadcrumbs={[{ label: 'Customer addresses' }]} title="Customer addresses">
                <DataTable
                    columns={COLUMNS}
                    rows={addresses.data}
                    meta={addresses.meta}
                    rowKey={(a) => a.id}
                    basePath="/dashboard/v2/client-addresses"
                    searchPlaceholder="Street, city, ZIP or customer"
                    emptyTitle="No addresses"
                />
            </Shell>
        </>
    );
}
