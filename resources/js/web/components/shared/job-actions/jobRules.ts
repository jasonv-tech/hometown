import type { ConfirmOptions } from '@/components/ui/ConfirmDialog';
import { BUSINESS_TIME_ZONE } from '@/lib/formatters';

/** What the actions read from a job. */
export interface ActionableJob {
    id: number;
    status: string;
    /** Its hour has passed and nobody closed it (Appointment::isToClose). */
    past_due: boolean;
    /** To close, but from earlier today: the pro may just be running late, so it can still move. */
    earlier_today?: boolean;
    /** Booked for a later day: the pro is not on the way to it, or working on it, yet. */
    later_day?: boolean;
    /** The platform cancelled it because it was left open, recently: it can still be marked done. */
    can_still_close?: boolean;
    scheduled_at: string | null;
    /** reachable: told about a move or a cancellation. has_account: told the job is done, and can rate it. */
    customer: { name: string; reachable?: boolean; has_account?: boolean } | null;
    /** Dollars. A job with only an estimate has no price until the pro gives what they charged. */
    price?: number | null;
    price_min?: number | null;
    price_max?: number | null;
}

interface NextStep {
    status: string;
    label: string;
}

/** The one step forward each status allows, named for what the pro is doing. */
const NEXT: Record<string, NextStep | undefined> = {
    scheduled: { status: 'on_route', label: 'I’m on the way' },
    rescheduled: { status: 'on_route', label: 'I’m on the way' },
    on_route: { status: 'arrived', label: 'I’ve arrived' },
    arrived: { status: 'in_progress', label: 'Start the work' },
    in_progress: { status: 'completed', label: 'Mark as done' },
};

export const CLOSED = ['completed', 'cancelled', 'declined'];

/** An estimate, or nothing: finishing it asks what the pro charged. */
export function hasNoSetPrice(job: ActionableJob): boolean {
    const range = job.price_min != null && job.price_max != null && job.price_max > job.price_min;
    return range || !hasPrice(job);
}

export function hasPrice(job: ActionableJob): boolean {
    return job.price != null && job.price > 0;
}

/** "2026-10-19T14:00", a time as the datetime input shows it: where the business is. */
export function inputValue(date: Date): string {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: BUSINESS_TIME_ZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(date);
    const part = (type: string) => parts.find((p) => p.type === type)?.value ?? '';
    return `${part('year')}-${part('month')}-${part('day')}T${part('hour')}:${part('minute')}`;
}

/**
 * On a phone, opening a dialog on its field pops the keyboard over the dialog before it is read; there, focus stays
 * where it was until the field is tapped.
 */
export function noKeyboardOnTouch(event: Event): void {
    if (window.matchMedia('(pointer: coarse)').matches) event.preventDefault();
}

/** What the job allows now, and how its customer is named and told. */
export interface JobFacts {
    /** Their name, or "the customer" in the middle of a sentence. */
    customer: string;
    /** Their name, or "The customer" at the start of one. */
    Customer: string;
    /** With nobody on file, nobody is told anything. */
    tells: boolean;
    /** A text conversation hears about a move or a cancellation; only an account hears the job is done and rates it. */
    hasAccount: boolean;
    /** A request still waiting for the pro: the time they give it confirms it. */
    waiting: boolean;
    moveLabel: string;
    /** On the way and started text the customer at once; arrived waits for the job's day. */
    next: NextStep | undefined;
    /** Booked and not started, the rule the server moves by. */
    movable: boolean;
    /** To close, but still its day: the server takes "on the way" all day. */
    runningLate: boolean;
    doneDescription: string;
}

function doneDescriptionOf(job: ActionableJob, customer: string, Customer: string, hasAccount: boolean): string {
    if (job.can_still_close) {
        return `We cancelled it because it was left open. Marking it done records the work${hasAccount ? `, and ${customer} can rate it` : ''}.`;
    }
    return hasAccount
        ? `${Customer} is told the job is finished and asked to rate it.`
        : 'It moves to your completed jobs.';
}

function moveLabelOf(job: ActionableJob): string {
    if (job.status !== 'pending') return 'Move to another time';
    return job.scheduled_at ? 'Confirm the time' : 'Set a time';
}

/** How the customer is named and what they hear about. */
function peopleOf(job: ActionableJob) {
    const { customer: person } = job;
    const tells = person != null && person.reachable !== false;
    return {
        customer: person?.name || 'the customer',
        Customer: person?.name || 'The customer',
        tells,
        hasAccount: person != null && (person.has_account ?? tells),
    };
}

export function factsOf(job: ActionableJob): JobFacts {
    const { customer, Customer, tells, hasAccount } = peopleOf(job);
    const lateToday = job.past_due && Boolean(job.earlier_today);
    return {
        customer,
        Customer,
        tells,
        hasAccount,
        waiting: job.status === 'pending',
        moveLabel: moveLabelOf(job),
        next: job.later_day ? undefined : NEXT[job.status],
        movable: ['pending', 'scheduled', 'rescheduled'].includes(job.status) && (!job.past_due || lateToday),
        runningLate: lateToday,
        doneDescription: doneDescriptionOf(job, customer, Customer, hasAccount),
    };
}

/** The question before a cancellation: a visit that didn't happen, or a job called off. */
function cancelQuestion(job: ActionableJob, facts: JobFacts): ConfirmOptions {
    const { tells, customer, Customer } = facts;
    if (job.past_due) {
        return {
            title: 'The visit didn’t happen?',
            description: `It comes off your schedule${tells ? ` and ${customer} is told` : ''}. This can’t be undone.`,
            confirmLabel: 'It didn’t happen',
            cancelLabel: 'Go back',
            variant: 'danger',
        };
    }
    // The time opens up only while it is ahead: a request from earlier today has none left.
    const ahead = job.scheduled_at !== null && new Date(job.scheduled_at).getTime() > Date.now();
    return {
        title: 'Cancel this job?',
        description: ahead
            ? `${tells ? `${Customer} is told, and the` : 'The'} time opens up again. This can’t be undone.`
            : `${tells ? `${Customer} is told. ` : ''}This can’t be undone.`,
        confirmLabel: 'Cancel job',
        cancelLabel: 'Keep it',
        variant: 'danger',
    };
}

/** What to ask before a status change; null when it goes without asking. */
export function questionFor(
    status: string,
    finishing: boolean,
    job: ActionableJob,
    facts: JobFacts,
): ConfirmOptions | null {
    if (status === 'cancelled') return cancelQuestion(job, facts);
    if (status !== 'completed' || finishing) return null;
    return {
        title: 'Mark this job as done?',
        description: facts.doneDescription,
        confirmLabel: 'Mark as done',
        cancelLabel: 'Not yet',
        variant: 'info',
    };
}

export function doneToast(status: string, job: ActionableJob): string {
    if (status === 'cancelled') return job.past_due ? 'Taken off your schedule' : 'Job cancelled';
    return status === 'completed' ? 'Job marked as done' : 'Job updated';
}
