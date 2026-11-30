import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CalendarCheck, DollarSign, Pencil, Star, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { StatCard } from '@/admin/patterns/stat-card';
import { Button } from '@/admin/ui/button';
import { Badge } from '@/admin/ui/badge';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { formatPriceRange, formatJobPrice } from '@/admin/lib/formatters';

type Listing = Props['listing'];
type Package = NonNullable<Listing['packages']>[number];

interface Props {
    listing: {
        id: number;
        title: string;
        description: string | null;
        price: number;
        price_min?: number | null;
        price_max?: number | null;
        price_range?: string | null;
        is_sponsored: boolean;
        company: { id: number; name: string } | null;
        packages?: {
            id: number;
            title: string | null;
            description: string | null;
            price: number | null;
            price_min: number | null;
            price_max: number | null;
            price_range: string | null;
            time_estimate_hours: number | null;
        }[];
    };
    /** From the business's reviews: a listing has none of its own. */
    business_rating: { rating: number; count: number } | null;
    /** Jobs booked on this listing. */
    bookings: number;
}

function formatPrice(listing: {
    price_range?: string | null;
    price_min?: number | null;
    price_max?: number | null;
    price?: number | null;
}): string {
    return formatJobPrice(listing, 'No price set');
}

function formatPackagePrice(pkg: {
    price_range: string | null;
    price_min: number | null;
    price_max: number | null;
    price: number | null;
}): string {
    if (pkg.price_range) return pkg.price_range;
    const low = pkg.price_min ?? pkg.price;
    const high = pkg.price_max ?? pkg.price;
    return low !== null || high !== null ? formatPriceRange(low ?? null, high ?? null) : '—';
}

function PackageItem({ p }: { p: Package }): ReactElement {
    return (
        <li className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3">
            <div className="flex items-start justify-between gap-3">
                <p className="text-sm font-medium text-[hsl(var(--v2-fg))]">{p.title || 'Untitled package'}</p>
                <span className="shrink-0 text-sm text-[hsl(var(--v2-fg-muted))] tabular-nums">
                    {formatPackagePrice(p)}
                    {p.time_estimate_hours ? ` · ${String(p.time_estimate_hours)}h` : ''}
                </span>
            </div>
            {p.description ? <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">{p.description}</p> : null}
        </li>
    );
}

function PackagesCard({ listing }: { listing: Listing }): ReactElement {
    const packages = listing.packages ?? [];
    // With no price and no packages, the page says so, not that it sells at one price.
    const hasPrice =
        Boolean(listing.price_range) ||
        [listing.price, listing.price_min, listing.price_max].some((v) => Number(v) > 0);
    return (
        <Card>
            <CardHeader>
                <CardTitle>Packages</CardTitle>
            </CardHeader>
            <CardContent>
                {packages.length === 0 ? (
                    <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                        {hasPrice ? 'Sold at one price, without packages.' : 'No packages.'}
                    </p>
                ) : (
                    <ul className="space-y-3">
                        {packages.map((p) => (
                            <PackageItem key={p.id} p={p} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function ratingTone(rating: Props['business_rating']): 'success' | 'warning' | 'neutral' {
    if (!rating) return 'neutral';
    return rating.rating >= 4 ? 'success' : 'warning';
}

function ListingStats({ listing, business_rating, bookings }: Props): ReactElement {
    return (
        <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <StatCard label="Price" value={formatPrice(listing)} icon={DollarSign} tone="primary" />
            <StatCard
                label="Business rating"
                value={business_rating ? `${business_rating.rating.toFixed(1)} / 5` : 'No reviews'}
                icon={Star}
                tone={ratingTone(business_rating)}
                hint={
                    business_rating
                        ? `${String(business_rating.count)} ${business_rating.count === 1 ? 'review' : 'reviews'}`
                        : undefined
                }
            />
            <StatCard label="Bookings" value={bookings} icon={CalendarCheck} tone="neutral" />
        </div>
    );
}

function ListingActions({ listing }: { listing: Listing }): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();
    const remove = async (): Promise<void> => {
        const ok = await confirm({
            title: `Delete “${listing.title}”?`,
            description: 'Customers stop seeing this service and it can’t be booked. This can’t be undone.',
            confirmLabel: 'Delete',
            cancelLabel: 'Keep it',
            variant: 'danger',
        });
        if (!ok) return;
        router.delete(`/dashboard/v2/listings/${String(listing.id)}`, {
            onSuccess: () => toast.success('Listing deleted'),
        });
    };

    return (
        <>
            {ConfirmDialog}
            <div className="flex items-center gap-2">
                {listing.is_sponsored ? (
                    <Badge tone="warning">
                        <Star className="size-3 fill-current" /> Sponsored
                    </Badge>
                ) : null}
                <Button variant="outline" asChild>
                    <Link href={`/dashboard/v2/listings/${String(listing.id)}/edit`}>
                        <Pencil className="size-3.5" /> Edit
                    </Link>
                </Button>
                <Button variant="destructive-outline" onClick={() => void remove()}>
                    <Trash2 className="size-3.5" /> Delete
                </Button>
            </div>
        </>
    );
}

export default function ListingDetail({ listing, business_rating, bookings }: Props): ReactElement {
    return (
        <>
            <Head title={listing.title} />
            <Shell
                breadcrumbs={[{ label: 'Listings', href: '/dashboard/v2/listings' }, { label: listing.title }]}
                title={listing.title}
                actions={<ListingActions listing={listing} />}
            >
                {/* No Packages figure: the card below lists them, and said "0" beside "No packages." */}
                <ListingStats listing={listing} business_rating={business_rating} bookings={bookings} />
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Description</CardTitle>
                            {listing.company?.name ? (
                                <CardDescription>Offered by {listing.company.name}</CardDescription>
                            ) : null}
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm whitespace-pre-line text-[hsl(var(--v2-fg))]">
                                {listing.description ?? 'No description.'}
                            </p>
                        </CardContent>
                    </Card>
                    <PackagesCard listing={listing} />
                </div>
            </Shell>
        </>
    );
}
