import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Plus, Star } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { formatJobPrice } from '@/admin/lib/formatters';

interface Listing {
    id: number;
    title: string;
    description: string | null;
    price: number;
    price_min?: number | null;
    price_max?: number | null;
    price_range?: string | null;
    is_sponsored: boolean;
    company: { id: number; name: string } | null;
    /** From the business's reviews; null when it has none. */
    business_rating: { rating: number; count: number } | null;
}

interface Props {
    listings: { data: Listing[]; meta: { current_page: number; last_page: number; per_page: number; total: number } };
    filters: { q?: string };
}

/** One way to say a listing's price across the panel, and the same words when there is none. */
function formatListingPrice(l: Listing): string {
    return formatJobPrice(l, 'No price set');
}

const COLUMNS: Column<Listing>[] = [
    {
        key: 'title',
        header: 'Title',
        render: (l) => (
            <div className="flex items-center gap-2">
                {l.is_sponsored ? (
                    <Star className="size-3.5 shrink-0 fill-[hsl(var(--v2-primary))] text-[hsl(var(--v2-primary))]" />
                ) : null}
                <Link
                    href={`/dashboard/v2/listings/${String(l.id)}`}
                    className="font-medium text-[hsl(var(--v2-fg))] hover:underline"
                >
                    {l.title}
                </Link>
            </div>
        ),
    },
    { key: 'company', header: 'Company', render: (l) => l.company?.name ?? '—' },
    {
        key: 'price',
        header: 'Price',
        align: 'right',
        render: (l) => <span className="tabular-nums">{formatListingPrice(l)}</span>,
    },
    {
        key: 'rating',
        header: 'Business rating',
        align: 'right',
        render: (l) =>
            l.business_rating ? (
                <span
                    className="inline-flex items-center gap-1 tabular-nums"
                    title={`${String(l.business_rating.count)} ${l.business_rating.count === 1 ? 'review' : 'reviews'}`}
                >
                    {l.business_rating.rating.toFixed(1)}
                    <Star className="size-3 fill-[hsl(var(--v2-primary))] text-[hsl(var(--v2-primary))]" />
                </span>
            ) : (
                <span className="text-[hsl(var(--v2-fg-muted))]">No reviews</span>
            ),
    },
    {
        key: 'sponsored',
        header: 'Sponsored',
        render: (l) =>
            l.is_sponsored ? (
                <Badge tone="warning">Yes</Badge>
            ) : (
                <span className="text-[hsl(var(--v2-fg-muted))]">No</span>
            ),
    },
];

export default function ListingsIndex({ listings }: Props): ReactElement {
    return (
        <>
            <Head title="Listings" />
            <Shell
                breadcrumbs={[{ label: 'Listings' }]}
                title="Listings"
                actions={
                    <Button asChild>
                        <Link href="/dashboard/v2/listings/create">
                            <Plus className="size-4" /> New listing
                        </Link>
                    </Button>
                }
            >
                <DataTable
                    columns={COLUMNS}
                    rows={listings.data}
                    meta={listings.meta}
                    rowKey={(l) => l.id}
                    basePath="/dashboard/v2/listings"
                    onRowClick={(l) => {
                        router.visit(`/dashboard/v2/listings/${String(l.id)}`);
                    }}
                    onSearch={(q) => {
                        router.get(
                            '/dashboard/v2/listings',
                            { q },
                            { preserveState: true, preserveScroll: true, replace: true },
                        );
                    }}
                    emptyTitle="No listings"
                />
            </Shell>
        </>
    );
}
