import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Building2 } from 'lucide-react';
import { formatPriceRange } from '@/admin/lib/formatters';
import type { CallPackage, Listing } from './types';

function Packages({
    listing,
    selected_package,
}: {
    listing: Listing;
    selected_package: CallPackage | null;
}): ReactElement {
    return (
        <div>
            <p className="mb-2 text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Available packages
            </p>
            <ul className="space-y-1.5">
                {listing.packages.slice(0, 5).map((p) => {
                    const selected = p.id === selected_package?.id;
                    return (
                        <li
                            key={p.id}
                            className={
                                selected
                                    ? 'flex items-center justify-between rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] px-2 py-1.5'
                                    : 'flex items-center justify-between rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] px-2 py-1.5'
                            }
                        >
                            <span className="text-[hsl(var(--v2-fg))]">
                                {p.title || 'Untitled'}
                                {selected ? (
                                    <Badge tone="primary" className="ml-2">
                                        Selected
                                    </Badge>
                                ) : null}
                            </span>
                            <span className="text-[hsl(var(--v2-fg-muted))]">
                                {formatPriceRange(p.price_min, p.price_max)}
                                {p.time_estimate_hours ? ` · ${String(p.time_estimate_hours)}h` : ''}
                            </span>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

export function ListingCard({
    listing,
    selected_package,
}: {
    listing: Listing;
    selected_package: CallPackage | null;
}): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Building2 className="size-4 text-[hsl(var(--v2-fg))]" />
                    Suggested contractor + listing
                </CardTitle>
                <CardDescription>
                    Shown to the rep when the quote fired. Click into the listing for the full package breakdown.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <div className="flex items-center justify-between">
                    <div>
                        <p className="font-medium text-[hsl(var(--v2-fg))]">{listing.title}</p>
                        {listing.company ? (
                            <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                {listing.company.name}
                                {listing.company.is_admin ? (
                                    <Badge tone="warning" className="ml-2">
                                        Hometown fallback
                                    </Badge>
                                ) : null}
                            </p>
                        ) : null}
                    </div>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={`/dashboard/v2/listings/${String(listing.id)}`}>Open listing</Link>
                    </Button>
                </div>
                {listing.description ? (
                    <p className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3 text-xs text-[hsl(var(--v2-fg-muted))]">
                        {listing.description}
                    </p>
                ) : null}
                {listing.packages.length > 0 ? (
                    <Packages listing={listing} selected_package={selected_package} />
                ) : null}
            </CardContent>
        </Card>
    );
}
