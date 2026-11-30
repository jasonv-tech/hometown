import type { ReactElement } from 'react';
import { AlertCircle, Building2, Clock, MapPin, Star } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Skeleton } from '@/admin/ui/skeleton';
import { EmptyState } from '@/admin/patterns/empty-state';
import { Button } from '@/admin/ui/button';
import { useCallStore } from '@/admin/features/calls/store';
import type { Quote, Slot } from '@/admin/features/calls/types';
import { formatDateTZ, formatPriceRange } from '@/admin/lib/formatters';
import { CustomSlotCheck } from './CustomSlotCheck';

type Suggestion = Quote['suggestions'][number];

function Updating(): ReactElement {
    return (
        <div className="space-y-4">
            <div className="flex items-center gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] px-3 py-2 text-xs font-medium text-[hsl(var(--v2-fg))]">
                <span className="relative flex size-2">
                    <span className="relative inline-flex size-2 rounded-full bg-[hsl(var(--v2-primary))]" />
                </span>
                AI is updating the quote…
            </div>
            <Card className="p-5">
                <Skeleton className="mb-3 h-4 w-1/3" />
                <Skeleton className="h-8 w-1/4" />
            </Card>
            <Card className="p-5">
                <Skeleton className="mb-3 h-4 w-1/4" />
                <Skeleton className="mb-2 h-14 w-full" />
                <Skeleton className="mb-2 h-14 w-full" />
                <Skeleton className="h-14 w-full" />
            </Card>
            <Card className="p-5">
                <Skeleton className="mb-2 h-4 w-1/3" />
                <Skeleton className="h-12 w-full" />
            </Card>
        </div>
    );
}

function ZoneCard({ quote }: { quote: Quote }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <div className="flex items-center justify-between">
                    <div>
                        <CardTitle>Contractors in zone</CardTitle>
                        <CardDescription>ZIP match + specialty + radius</CardDescription>
                    </div>
                    <Badge tone={quote.contractors_in_zone > 0 ? 'success' : 'warning'}>
                        {quote.contractors_in_zone} available
                    </Badge>
                </div>
            </CardHeader>
            {quote.fallback === 'hometown-4bd' ? (
                <CardContent>
                    <div className="flex items-start gap-2 rounded-[var(--v2-radius-md)] bg-[hsl(var(--v2-warning-soft))] p-3 text-xs text-[hsl(var(--v2-warning-fg))]">
                        <AlertCircle className="size-4 shrink-0" />
                        <div>
                            <p className="font-medium">Hometown fallback</p>
                            <p className="opacity-80">
                                No contractor has signed up for this ZIP yet, so the default 4-business-day lead time
                                applies.
                            </p>
                        </div>
                    </div>
                </CardContent>
            ) : null}
        </Card>
    );
}

const PICKED =
    'flex w-full items-center gap-3 rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3 text-left transition-colors';
const UNPICKED =
    'flex w-full items-center gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-3 text-left transition-colors hover:border-[hsl(var(--v2-border-strong))] hover:bg-[hsl(var(--v2-surface-2))]';

function SlotButton({ slot, selected, onPick }: { slot: Slot; selected: boolean; onPick: () => void }): ReactElement {
    return (
        <button onClick={onPick} className={selected ? PICKED : UNPICKED}>
            <Clock className="size-4 text-[hsl(var(--v2-fg))]" />
            <div className="flex-1">
                <p className="text-sm font-medium text-[hsl(var(--v2-fg))]">{formatDateTZ(slot.start)}</p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{slot.duration_minutes ?? 60} min</p>
            </div>
            {selected ? <Badge tone="primary">Selected</Badge> : null}
        </button>
    );
}

function SlotsCard({ quote, top }: { quote: Quote; top: Suggestion | undefined }): ReactElement {
    const selectedSlot = useCallStore((s) => s.selectedSlot);
    const setSlot = useCallStore((s) => s.setSlot);
    const setContractor = useCallStore((s) => s.setContractor);
    // Admin/fallback bookings get the 4-biz-day lead time; matched contractors get 3. Keep in sync with
    // SchedulingService::proposeTimes.
    const leadDays = quote.fallback === 'hometown-4bd' || top?.is_hometown_fallback ? 4 : 3;
    return (
        <Card>
            <CardHeader>
                <CardTitle>Top slots</CardTitle>
                <CardDescription>Read one to the customer. Click to select.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2">
                {quote.slots.length === 0 ? (
                    <EmptyState title="No slots available" description="Adjust service type or duration." />
                ) : (
                    quote.slots.map((slot) => (
                        <SlotButton
                            key={`${slot.start}-${String(slot.company_id)}`}
                            slot={slot}
                            selected={selectedSlot?.start === slot.start && selectedSlot.company_id === slot.company_id}
                            onPick={() => {
                                setSlot(slot);
                                if (top) setContractor(top.company_id);
                            }}
                        />
                    ))
                )}
                <CustomSlotCheck leadDays={leadDays} />
            </CardContent>
        </Card>
    );
}

function SuggestedPro({ top }: { top: Suggestion }): ReactElement {
    return (
        <div className="flex items-center gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3">
            <div className="flex size-10 items-center justify-center rounded-full bg-[hsl(var(--v2-primary-soft))] text-sm font-bold text-[hsl(var(--v2-fg))]">
                {top.name.charAt(0).toUpperCase()}
            </div>
            <div className="flex-1">
                <p className="text-sm font-medium text-[hsl(var(--v2-fg))]">{top.name}</p>
                <div className="mt-0.5 flex items-center gap-2 text-xs text-[hsl(var(--v2-fg-muted))]">
                    {top.distance_km !== null ? (
                        <span className="flex items-center gap-1">
                            <MapPin className="size-3" /> {top.distance_km.toFixed(1)} km
                        </span>
                    ) : null}
                    {top.rating !== null ? (
                        <span className="flex items-center gap-1">
                            <Star className="size-3 text-[hsl(var(--v2-primary))]" /> {top.rating.toFixed(1)}
                        </span>
                    ) : null}
                </div>
            </div>
            {top.is_hometown_fallback ? (
                <Badge tone="warning">Fallback</Badge>
            ) : (
                <Badge tone="success">Preferred</Badge>
            )}
        </div>
    );
}

export function LiveQuoteCard({ loading }: { loading?: boolean }): ReactElement {
    const quote = useCallStore((s) => s.quote);
    const recomputing = useCallStore((s) => s.recomputing);

    // "Updating…" state, either the debounce is counting down after an input change, or the AI request is in flight.
    // Hide stale numbers so the rep doesn't read a price that's about to change.
    if (loading || recomputing) return <Updating />;
    if (!quote) {
        return (
            <EmptyState
                icon={Building2}
                title="Live quote"
                description="Enter ZIP and service to see contractor availability, top slots, and price range."
            />
        );
    }
    const top = quote.suggestions[0];
    return (
        <div className="space-y-4">
            <ZoneCard quote={quote} />
            <SlotsCard quote={quote} top={top} />
            <Card>
                <CardHeader>
                    <CardTitle>Suggested contractor</CardTitle>
                    <CardDescription>
                        Price range: {formatPriceRange(quote.price_range.low, quote.price_range.high)}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {top ? (
                        <SuggestedPro top={top} />
                    ) : (
                        <Button variant="outline" disabled className="w-full">
                            No contractor picked yet
                        </Button>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
