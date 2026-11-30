import type { ReactElement } from 'react';
import { BentoTile, CompanyAvatar } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconArrowRight, IconCalendarEvent, IconClock, IconMessages, IconStar } from '@/components/icons';
import { formatAppointmentTime } from '@/lib/formatters';
import type { AppointmentLite } from '../types';
import { StatusBadge } from '@/components/ui/StatusBadge';

interface Props {
    appt?: AppointmentLite | undefined;
    /** With nothing ahead: a visit whose day passed and the pro has not closed. */
    waiting?: AppointmentLite | null | undefined;
    /** Maturity buckets, "new" customers see a friendlier onboarding CTA. */
    maturity: 'new' | 'active' | 'power';
    /** The pro this customer joined; the empty state waits on them instead of offering a match. */
    pro?: string | null | undefined;
    /** Nothing beside it on the row (no invoices owed): take the whole width instead of leaving a hole. */
    wide?: boolean | undefined;
}

/** Coerce the shared AppointmentLite (numeric|string id) to a sibling shape with status guarantees. */
function status(appt: AppointmentLite): string {
    return appt.status ?? 'scheduled';
}

/**
 * NextAppointmentBlock, client-side hero. When a service is booked, shows the live status with a pulse-dot +
 * Message/Reschedule CTAs. Empty state is the warmest possible: "Find your perfect pro" via AI chat.
 */
export function NextAppointmentBlock({
    appt,
    waiting = null,
    maturity,
    pro = null,
    wide = false,
}: Props): ReactElement {
    const col = { base: 12, xl: wide ? 12 : 8 } as const;
    if (appt) return <BookedHero appt={appt} col={col} />;
    if (waiting) return <BookedHero appt={waiting} col={col} waiting />;
    if (pro) return <WaitingOnThePro pro={pro} col={col} />;
    return <EmptyHero maturity={maturity} col={col} />;
}

interface Col {
    base: 12;
    xl: 12 | 8;
}

function WaitingOnThePro({ pro, col }: { pro: string; col: Col }) {
    return (
        <BentoTile col={col} accent>
            <div className="flex flex-col items-center justify-center gap-3 py-2 text-center">
                <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-portal-accent-soft text-foreground">
                    <IconCalendarEvent size={26} stroke={1.75} />
                </div>
                <div>
                    <p className="font-display text-xl font-semibold tracking-tight text-foreground">
                        No appointments yet
                    </p>
                    <p className="mx-auto mt-1.5 max-w-md text-sm text-muted-foreground">
                        When {pro} schedules your work, it shows up here.
                    </p>
                </div>
            </div>
        </BentoTile>
    );
}

// The hero above already invites a new customer to describe the job; this card
// says what it is for, so the two do not repeat each other.
function EmptyHero({ maturity, col }: { maturity: 'new' | 'active' | 'power'; col: Col }) {
    const isNew = maturity === 'new';
    return (
        <BentoTile col={col} accent>
            <div className="flex flex-col items-center justify-center gap-3 py-2 text-center">
                <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-portal-accent-soft text-foreground">
                    <IconStar size={26} stroke={1.75} />
                </div>
                <div>
                    <p className="font-display text-xl font-semibold tracking-tight text-foreground">
                        No upcoming appointments
                    </p>
                    <p className="mx-auto mt-1.5 max-w-md text-sm text-muted-foreground">
                        {isNew
                            ? 'When you book a pro, the visit shows up here with its time and status.'
                            : 'Book your next service and it shows up here.'}
                    </p>
                </div>
                <Button
                    asChild
                    size="sm"
                    className="h-9 gap-1.5 bg-portal-accent text-portal-accent-fg hover:opacity-90"
                >
                    <a href="/portal/chat?new=1">
                        <IconStar size={14} stroke={2} />
                        {isNew ? 'Find a pro' : 'Book a service'}
                    </a>
                </Button>
            </div>
        </BentoTile>
    );
}

const serviceOf = (appt: AppointmentLite): string =>
    appt.title ?? appt.service_title ?? appt.listing?.title ?? 'Service';

/** What the card is about, and where it stands: the same badge the appointments page shows. */
function HeroTop({ appt, waiting }: { appt: AppointmentLite; waiting: boolean }): ReactElement {
    const s = status(appt);
    const showPulse = !waiting && ['on_route', 'arrived', 'in_progress'].includes(s);
    return (
        <>
            <div className="flex items-center justify-between gap-2">
                <p className="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                    {waiting ? 'Last visit' : 'Next appointment'}
                </p>
                <span className="inline-flex shrink-0 items-center gap-1.5">
                    {showPulse ? <span className="pulse-dot" /> : null}
                    {waiting ? (
                        <StatusBadge status="past_due" label="Waiting for your pro" size="sm" />
                    ) : (
                        <StatusBadge status={s} size="sm" />
                    )}
                </span>
            </div>
            <div className="flex items-start gap-3">
                <CompanyAvatar company={appt.company} size="lg" />
                <div className="min-w-0 flex-1">
                    <h2 className="truncate font-display text-xl font-semibold tracking-tight text-foreground sm:text-2xl">
                        {serviceOf(appt)}
                    </h2>
                    <p className="mt-0.5 truncate text-sm text-muted-foreground">
                        {appt.company?.name ?? 'Contractor'}
                    </p>
                </div>
            </div>
        </>
    );
}

function BookedHero({
    appt,
    col,
    waiting = false,
}: {
    appt: AppointmentLite;
    col: Col;
    waiting?: boolean;
}): ReactElement {
    return (
        <BentoTile col={col} accent>
            <div className="flex h-full flex-col gap-3">
                <HeroTop appt={appt} waiting={waiting} />
                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                    <IconClock size={14} stroke={1.75} className="shrink-0" />
                    <span className="truncate">
                        {appt.scheduled_at ? formatAppointmentTime(appt.scheduled_at) : 'Not scheduled yet'}
                    </span>
                </div>
                {waiting ? (
                    <p className="text-sm text-muted-foreground">
                        The day passed and {appt.company?.name ?? 'your pro'} hasn’t marked it done yet. If it didn’t
                        happen, message them.
                    </p>
                ) : null}
                <div className="mt-auto flex flex-wrap gap-2">
                    <Button
                        asChild
                        size="sm"
                        className="h-9 gap-1.5 bg-portal-accent text-portal-accent-fg hover:opacity-90"
                    >
                        <a href={`/portal/client/appointments/${String(appt.id)}`}>
                            <IconMessages size={14} stroke={2} />
                            Message
                        </a>
                    </Button>
                    <Button asChild size="sm" variant="ghost" className="h-9 gap-1.5">
                        <a href={`/portal/client/appointments/${String(appt.id)}`}>
                            Details
                            <IconArrowRight size={14} stroke={2} />
                        </a>
                    </Button>
                </div>
            </div>
        </BentoTile>
    );
}
