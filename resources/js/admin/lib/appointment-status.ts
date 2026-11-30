import { formatDateTZ, priceValue, type PricedJob } from './formatters';

type AppointmentTone = 'success' | 'primary' | 'warning' | 'destructive' | 'info' | 'neutral';

export interface AppointmentStatusInfo {
    label: string;
    tone: AppointmentTone;
    /** The calendar's dot color. */
    dot: string;
}

/** The words appointments are stored with, as in app/Enums/AppointmentStatus.php. */
const STATUSES: Record<string, AppointmentStatusInfo> = {
    pending: { label: 'Pending', tone: 'warning', dot: 'bg-[hsl(var(--v2-warning))]' },
    scheduled: { label: 'Scheduled', tone: 'info', dot: 'bg-[hsl(var(--v2-info))]' },
    rescheduled: { label: 'Rescheduled', tone: 'warning', dot: 'bg-[hsl(var(--v2-warning))]' },
    on_route: { label: 'On the way', tone: 'primary', dot: 'bg-[hsl(var(--v2-primary))]' },
    arrived: { label: 'Arrived', tone: 'primary', dot: 'bg-[hsl(var(--v2-primary))]' },
    in_progress: { label: 'In progress', tone: 'primary', dot: 'bg-[hsl(var(--v2-primary))]' },
    completed: { label: 'Completed', tone: 'success', dot: 'bg-[hsl(var(--v2-success))]' },
    cancelled: { label: 'Cancelled', tone: 'destructive', dot: 'bg-[hsl(var(--v2-destructive))]' },
    declined: { label: 'Declined', tone: 'destructive', dot: 'bg-[hsl(var(--v2-destructive))]' },
};

/** The numbers older rows of the history still carry. */
// The same map as AppointmentStatus::LEGACY on the server: numbered rows and the old words.
const LEGACY: Record<string, string> = {
    '0': 'pending',
    '1': 'scheduled',
    '2': 'scheduled',
    '3': 'declined',
    '4': 'in_progress',
    '5': 'completed',
    '6': 'cancelled',
    accepted: 'scheduled',
    confirmed: 'scheduled',
    work_started: 'in_progress',
    work_complete: 'completed',
    finished: 'completed',
};

// "To close", as the pro reads it on Jobs and the calendar: the team and the pro call it the same.
const PAST_DUE: AppointmentStatusInfo = { label: 'To close', tone: 'warning', dot: 'bg-[hsl(var(--v2-warning))]' };

/**
 * A confirmed job whose hour has passed without being closed, as the pro's pages
 * and reports count it (Appointment::isToClose): "Scheduled" read as work still
 * coming, three hours after it.
 */
export function isPastDue(
    value: string | number | null | undefined,
    scheduledAt: string | null | undefined,
    now: Date = new Date(),
): boolean {
    const raw = value === null || value === undefined ? '' : String(value);
    const key = LEGACY[raw] ?? raw;

    return (
        (key === 'scheduled' || key === 'rescheduled') &&
        !!scheduledAt &&
        new Date(scheduledAt).getTime() < now.getTime()
    );
}

/** How a status reads. With the job's time, a confirmed job whose hour has passed reads "To close". */
export function appointmentStatus(
    value: string | number | null | undefined,
    scheduledAt?: string | null,
): AppointmentStatusInfo {
    if (isPastDue(value, scheduledAt)) {
        return PAST_DUE;
    }
    const raw = value === null || value === undefined ? '' : String(value);
    const key = LEGACY[raw] ?? raw;

    return (
        STATUSES[key] ?? {
            label: key ? key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ') : 'Unknown',
            tone: 'neutral',
            dot: 'bg-[hsl(var(--v2-fg-subtle))]',
        }
    );
}

/** The codes the source column keeps for a booking the team took on a call. */
const SOURCES: Record<string, string> = { call_intake: 'Phone call', quick_booking: 'Phone call' };

/**
 * Where a booking came from, in words: the column keeps a code for a call the team took and for a booking the customer
 * made in one tap in the app ("app"), and nothing for the rest, which Homie booked or a pro or the team put in by hand.
 * A code this list doesn't know reads as words with a capital: "App".
 */
export function appointmentSource(source: string | null | undefined, createdByAi = false): string {
    if (source) {
        const words = source.replace(/_/g, ' ');
        return SOURCES[source] ?? words.charAt(0).toUpperCase() + words.slice(1);
    }
    return createdByAi ? 'Homie' : 'Manual';
}

/** A finished job with no price has none yet: its estimate is not what was charged. Old status codes count too. */
export function hasNoPriceYet(job: PricedJob & { status?: string | number | null }): boolean {
    const raw = job.status === null || job.status === undefined ? '' : String(job.status);

    return (LEGACY[raw] ?? raw) === 'completed' && priceValue(job.price) === null;
}

/** A list row shows an amount when there is a price or an estimate, or to say a finished job has none yet. */
export function showsAmount(
    job: PricedJob & { status?: string | number | null; price_min?: number | string | null },
): boolean {
    return hasNoPriceYet(job) || priceValue(job.price) !== null || priceValue(job.price_min ?? null) !== null;
}

/** Cancelled or declined: its estimate was never money, and the lists say it quieter. */
export function isCalledOff(value: string | number | null | undefined): boolean {
    const raw = value === null || value === undefined ? '' : String(value);
    const key = LEGACY[raw] ?? raw;

    return key === 'cancelled' || key === 'declined';
}

/**
 * The panel's "It didn't happen" dialog. A visit from earlier today may just have a pro running
 * late, and the customer would read that it didn't happen while the pro is on the way.
 */
export function didNotHappenDescription(
    scheduledAt: string | null | undefined,
    now: Date = new Date(),
    callAt: string | null = null,
): string {
    const told = callAt
        ? `We’ll tell the pro that our team took the visit off the calendar because it didn’t happen. ${textsOff(callAt)} This can’t be undone.`
        : 'We’ll tell the customer and the pro that our team took the visit off the calendar because it didn’t happen. This can’t be undone.';
    if (!scheduledAt || formatDateTZ(scheduledAt, 'yyyy-MM-dd') !== formatDateTZ(now, 'yyyy-MM-dd')) {
        return told;
    }

    return `This visit was today at ${formatDateTZ(scheduledAt, 'h:mm a')}. The pro may just be running late: check with them first. ${told}`;
}

/**
 * The panel's "Cancel this appointment?": who is told, and whether the time opens up, which it
 * does only while it is still ahead. A customer who texted STOP is not told: the team calls.
 */
export function teamCancelDescription(
    scheduledAt: string | null | undefined,
    callAt: string | null = null,
    now: Date = new Date(),
): string {
    const opens = scheduledAt && new Date(scheduledAt).getTime() > now.getTime() ? ', and the time opens up again' : '';

    return callAt
        ? `The pro is told that our team called it off${opens}. ${textsOff(callAt)} This can’t be undone.`
        : `The customer and the pro are told that our team called it off${opens}. This can’t be undone.`;
}

/** A customer who texted STOP to the pro's line hears nothing by text: the dialogs say to call. */
export function textsOff(callAt: string): string {
    return `The customer turned off texts from the pro’s line, so call the customer at ${callAt}.`;
}

/** The panel's "on the way" and "started" dialogs: no promise to tell a customer who turned texts off. */
export function stepTitle(step: 'on_route' | 'in_progress', callAt: string | null): string {
    if (callAt) {
        return step === 'on_route' ? 'Mark this appointment as on the way?' : 'Mark this appointment as started?';
    }

    return step === 'on_route' ? 'Tell the customer the pro is on the way?' : 'Tell the customer the work has started?';
}
