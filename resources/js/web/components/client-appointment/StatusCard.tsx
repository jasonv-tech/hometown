import type { ReactElement } from 'react';
import { Ban, CalendarClock, DollarSign, Search, Send, Star } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { formatAppointmentTime, formatJobPrice } from '@/lib/formatters';
import { AddressRow, DetailRow, PhoneRow, Stepper } from './DetailRows';
import { statusStep, type AppointmentDTO, type AppointmentFacts } from './types';

function Badge({ appointment, pastDue }: { appointment: AppointmentDTO; pastDue: boolean }): ReactElement {
    // Booked is booked: nothing asks the pro to confirm a booking Homie made in their open hours.
    if (pastDue) return <StatusBadge status="past_due" label="Waiting for your pro" />;
    if (appointment.did_not_happen) return <StatusBadge status="cancelled" label="Didn’t happen" />;
    return <StatusBadge status={appointment.status} />;
}

function PriceRow({ appointment }: { appointment: AppointmentDTO }): ReactElement | null {
    const { price_min: min, price_max: max } = appointment;
    const price = formatJobPrice(appointment.price != null ? Number(appointment.price) : null, min, max);
    if (!price) return null;
    const quotedRange = min != null && max != null && max > min;
    return (
        <DetailRow icon={<DollarSign className="h-4 w-4" />} label={quotedRange ? 'Estimate' : 'Price'} value={price} />
    );
}

/** Where the booking stands: the steps while it is on, or what the email said when it is off. */
function Outcome({ appointment, facts }: { appointment: AppointmentDTO; facts: AppointmentFacts }): ReactElement {
    if (facts.declined) {
        // What the email says, with its next step: the booking is off, and Homie can find another pro.
        return (
            <div className="space-y-3 rounded-lg bg-muted px-3 py-2.5">
                <p className="text-sm text-foreground">
                    This appointment won’t go ahead. Homie can find you another pro.
                </p>
                <Button asChild className="h-10 w-full gap-1">
                    <a href={facts.bookAgainUrl}>
                        <Search className="h-4 w-4" /> Find another pro
                    </a>
                </Button>
            </div>
        );
    }
    if (facts.cancelled) {
        // What the cancellation email says, with its button. Rating, when it can still be done, stays first.
        return (
            <div className="space-y-3 rounded-lg bg-muted px-3 py-2.5">
                <p className="text-sm text-foreground">
                    {appointment.cancelled_note ?? 'This appointment was cancelled.'}{' '}
                    {appointment.cancelled_next ?? 'Homie can find you a new time, or another pro.'}
                </p>
                <Button asChild variant={facts.canReview ? 'outline' : 'default'} className="h-10 w-full gap-1">
                    <a href={facts.bookAgainUrl}>
                        <Search className="h-4 w-4" /> {appointment.cancelled_action ?? 'Book again'}
                    </a>
                </Button>
            </div>
        );
    }
    if (facts.pastDue) {
        return (
            <p className="rounded-lg bg-muted px-3 py-2.5 text-sm text-foreground">
                The date of this appointment has passed and {facts.proName} hasn’t marked it done yet. If it happened,
                you can rate it once they mark it done. If it didn’t, tap It didn’t happen, or message them first.
            </p>
        );
    }
    return (
        <div className="pt-2">
            <Stepper current={statusStep(appointment.status)} />
        </div>
    );
}

export interface CardActions {
    onReview: () => void;
    onMessage: () => void;
    onCancel: () => void;
}

function Actions({ facts, actions }: { facts: AppointmentFacts; actions: CardActions }): ReactElement | null {
    const { canReview, pastDue, canCancel } = facts;
    // Only when there is something to do: an empty row left a gap under a closed booking's note.
    if (!canReview && !pastDue && !canCancel) return null;
    return (
        <div className="flex flex-col gap-2 pt-3">
            {canReview ? (
                <Button onClick={actions.onReview} className="h-10 gap-1">
                    <Star className="h-4 w-4" /> Leave a review
                </Button>
            ) : null}
            {pastDue ? (
                <Button variant="outline" onClick={actions.onMessage} className="h-10 gap-1">
                    <Send className="h-4 w-4" /> Message {facts.proName}
                </Button>
            ) : null}
            {canCancel ? (
                <Button
                    variant="outline"
                    onClick={actions.onCancel}
                    className="h-10 gap-1 text-destructive hover:text-destructive"
                >
                    <Ban className="h-4 w-4" /> {pastDue ? 'It didn’t happen' : 'Cancel appointment'}
                </Button>
            ) : null}
        </div>
    );
}

export default function StatusCard({
    appointment,
    facts,
    givenAddress,
    onGivenAddress,
    actions,
}: {
    appointment: AppointmentDTO;
    facts: AppointmentFacts;
    givenAddress: string | null;
    onGivenAddress: (address: string) => void;
    actions: CardActions;
}): ReactElement {
    const phone = appointment.company?.phone;
    return (
        <Card>
            <CardHeader className="px-6">
                <div className="flex items-center gap-3">
                    <CompanyBadge name={facts.ProName} logoUrl={appointment.company?.logo_url} size="lg" />
                    <div className="min-w-0">
                        <CardTitle className="truncate text-base">{facts.ProName}</CardTitle>
                        <p className="truncate text-xs text-muted-foreground">
                            {appointment.service_title ?? appointment.listing?.title ?? 'Service'}
                        </p>
                    </div>
                </div>
                <div className="mt-2">
                    <Badge appointment={appointment} pastDue={facts.pastDue} />
                </div>
            </CardHeader>
            {/* px-6, as its header: the body starts where the title does. */}
            <CardContent className="space-y-3 px-6 text-sm">
                <DetailRow
                    icon={<CalendarClock className="h-4 w-4" />}
                    label="When"
                    value={
                        appointment.scheduled_at ? formatAppointmentTime(appointment.scheduled_at) : 'Not scheduled yet'
                    }
                />
                {phone ? <PhoneRow phone={phone} /> : null}
                <AddressRow
                    appointment={appointment}
                    proName={facts.proName}
                    givenAddress={givenAddress}
                    onGiven={onGivenAddress}
                />
                <PriceRow appointment={appointment} />
                <Outcome appointment={appointment} facts={facts} />
                <Actions facts={facts} actions={actions} />
            </CardContent>
        </Card>
    );
}
