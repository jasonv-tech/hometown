import type { ReactElement } from 'react';
import { Clock, Package as PackageIcon, Wrench } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { formatDateTZ, formatDollars, formatJobPrice, formatPriceRange, priceValue } from '@/admin/lib/formatters';
import { hasNoPriceYet } from '@/admin/lib/appointment-status';
import { duration, endingReason, type AppointmentDetailProps, type Appointment } from './appointment';

type Package = NonNullable<AppointmentDetailProps['selected_package']>;

function EndedNote({ endedBecause }: { endedBecause: string }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3">
            <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Why it ended</p>
            <p className="mt-0.5 text-[hsl(var(--v2-fg))]">{endedBecause}</p>
        </div>
    );
}

/** The estimate the booking carried and the price the job has, as the pro's page names them. */
function priceTexts(appointment: Appointment): { estimate: string; priceText: string | null } {
    const estimate = formatJobPrice(
        { price_range: appointment.price_range, price_min: appointment.price_min, price_max: appointment.price_max },
        'Not set yet',
    );
    // A range is an estimate: the price beside it is its low end, which Homie keeps until the pro gives the real one.
    const [low, high] = [priceValue(appointment.price_min), priceValue(appointment.price_max)];
    const onlyAnEstimate = low !== null && high !== null && high > low;
    const price = priceValue(appointment.price);
    return { estimate, priceText: !onlyAnEstimate && price !== null ? formatDollars(price) : null };
}

/** One number called a range said nothing; the same number twice, once is enough. */
function PriceBox({ appointment }: { appointment: Appointment }): ReactElement {
    const { estimate, priceText } = priceTexts(appointment);
    return (
        <div className="grid grid-cols-2 gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3">
            {estimate !== priceText ? (
                <div>
                    <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Estimate</p>
                    <p className="mt-0.5 font-semibold whitespace-nowrap text-[hsl(var(--v2-fg))] tabular-nums">
                        {estimate}
                    </p>
                </div>
            ) : null}
            <div>
                <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Price</p>
                {/* A finished job with none has no price yet, as the list and the pro's pages say it. */}
                <p className="mt-0.5 font-semibold whitespace-nowrap text-[hsl(var(--v2-fg))] tabular-nums">
                    {priceText ?? (hasNoPriceYet(appointment) ? 'No price yet' : 'Not set yet')}
                </p>
            </div>
        </div>
    );
}

/** What Homie booked, in the booking's own words. The title, the estimate and the hours are above already. */
function HomieBooked({ appointment }: { appointment: Appointment }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3">
            <p className="text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg))] uppercase">
                <PackageIcon className="mr-1 inline size-3" /> What Homie booked
            </p>
            {appointment.service_description ? (
                <p className="mt-1 text-sm text-[hsl(var(--v2-fg))]">{appointment.service_description}</p>
            ) : null}
            {appointment.details ? (
                <div
                    className={
                        appointment.service_description
                            ? 'mt-3 border-t border-[hsl(var(--v2-primary))]/30 pt-3'
                            : 'mt-1'
                    }
                >
                    <p className="text-[10px] font-semibold tracking-wide text-[hsl(var(--v2-fg))] uppercase">
                        The customer’s request, as Homie wrote it
                    </p>
                    <p className="mt-1 text-sm whitespace-pre-line text-[hsl(var(--v2-fg))]">{appointment.details}</p>
                </div>
            ) : null}
        </div>
    );
}

/** A booking from a listing shows its package. */
function PackageBox({ selected_package }: { selected_package: Package }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3">
            {/* On a phone the price goes under the title: two columns left the words 136 px. */}
            <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                <div>
                    <p className="text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg))] uppercase">
                        <PackageIcon className="mr-1 inline size-3" /> Selected package
                    </p>
                    <p className="mt-1 font-medium text-[hsl(var(--v2-fg))]">
                        {selected_package.title || 'Untitled package'}
                    </p>
                    {selected_package.description ? (
                        <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">{selected_package.description}</p>
                    ) : null}
                </div>
                <div className="shrink-0 sm:text-right">
                    <p className="font-semibold text-[hsl(var(--v2-fg))]">
                        {formatPriceRange(selected_package.price_min, selected_package.price_max)}
                    </p>
                    {selected_package.time_estimate_hours ? (
                        <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                            {duration(selected_package.time_estimate_hours * 60)} of work
                        </p>
                    ) : null}
                </div>
            </div>
        </div>
    );
}

function About({ displayDescription }: { displayDescription: string }): ReactElement {
    return (
        <div>
            <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">About this service</p>
            <p className="mt-1 text-[hsl(var(--v2-fg))]">{displayDescription}</p>
        </div>
    );
}

/** The customer's notes from the booking. On Homie's bookings they are the brief inside "What Homie booked". */
function Notes({ appointment }: { appointment: Appointment }): ReactElement {
    return (
        <div>
            <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Customer notes</p>
            <p className="mt-1 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3 whitespace-pre-line text-[hsl(var(--v2-fg))]">
                {appointment.details}
            </p>
        </div>
    );
}

type ListingPackage = NonNullable<NonNullable<Appointment['listing']>['packages']>[number];

/** The listing's other packages, for a manual booking where the listing really defines the service. */
function OtherPackages({
    packages,
    selected_package,
}: {
    packages: ListingPackage[];
    selected_package: Package | null;
}): ReactElement {
    return (
        <div>
            <p className="mb-2 text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Other packages on this listing
            </p>
            <ul className="space-y-1.5">
                {packages
                    .filter((p) => p.id !== selected_package?.id)
                    .slice(0, 4)
                    .map((p) => (
                        <li
                            key={p.id}
                            className="flex items-center justify-between rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] px-2 py-1.5 text-xs"
                        >
                            <span className="text-[hsl(var(--v2-fg))]">{p.title || 'Untitled'}</span>
                            <span className="text-[hsl(var(--v2-fg-muted))]">
                                {formatPriceRange(p.price_min, p.price_max)}
                                {p.time_estimate_hours ? ` · ${String(p.time_estimate_hours)}h` : ''}
                            </span>
                        </li>
                    ))}
            </ul>
        </div>
    );
}

/** Why a booking ended: the reason's words, then what the team wrote. */
export function endedBecauseOf(appointment: Appointment, teamNote: string | null): string | null {
    if (!['cancelled', 'declined'].includes(String(appointment.status))) return null;
    return [endingReason(appointment.cancellation_reason), teamNote].filter(Boolean).join(' ') || null;
}

function Booked({
    appointment,
    selected_package,
}: {
    appointment: Appointment;
    selected_package: Package | null;
}): ReactElement | null {
    if (appointment.created_by_ai && (appointment.service_description || appointment.details)) {
        return <HomieBooked appointment={appointment} />;
    }
    return selected_package ? <PackageBox selected_package={selected_package} /> : null;
}

/**
 * About this service, the notes and the listing's other packages only for MANUAL bookings: AI rows would otherwise
 * show stale catch-all listing copy ("Soffit, fascia, …") that does not match the booking.
 */
function ManualDetails({
    appointment,
    selected_package,
}: {
    appointment: Appointment;
    selected_package: Package | null;
}): ReactElement | null {
    if (appointment.created_by_ai) return null;
    const displayDescription = appointment.service_description || appointment.listing?.description || null;
    const packages = appointment.listing?.packages ?? [];
    return (
        <>
            {displayDescription ? <About displayDescription={displayDescription} /> : null}
            {appointment.details ? <Notes appointment={appointment} /> : null}
            {packages.length > 1 ? <OtherPackages packages={packages} selected_package={selected_package} /> : null}
        </>
    );
}

export function JobCard({
    appointment,
    selected_package,
    endedBecause,
}: {
    appointment: Appointment;
    selected_package: Package | null;
    endedBecause: string | null;
}): ReactElement {
    const isAiBooking = appointment.created_by_ai;
    // What was booked, as the list, the pro and the customer name it; the listing only when the job has no title.
    const displayTitle = appointment.service_title || appointment.listing?.title || 'Job';
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                {/* The icon keeps its size and sits on the first line of a title that wraps. */}
                <CardTitle className="flex items-start gap-2">
                    <Wrench className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-fg))]" />
                    {displayTitle}
                    {isAiBooking ? (
                        <Badge tone="info" className="ml-1">
                            Booked by Homie
                        </Badge>
                    ) : null}
                </CardTitle>
                <CardDescription className="flex items-center gap-1">
                    <Clock className="size-3" />
                    {appointment.scheduled_at ? formatDateTZ(appointment.scheduled_at) : 'Not scheduled yet'}
                    {appointment.time_estimate_minutes ? ` · ${duration(appointment.time_estimate_minutes)}` : ''}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4 text-sm">
                {endedBecause ? <EndedNote endedBecause={endedBecause} /> : null}
                <PriceBox appointment={appointment} />
                <Booked appointment={appointment} selected_package={selected_package} />
                <ManualDetails appointment={appointment} selected_package={selected_package} />
            </CardContent>
        </Card>
    );
}
