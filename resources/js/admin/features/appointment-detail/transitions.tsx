import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { IconMessageCircleOff } from '@tabler/icons-react';
import type { ConfirmOptions } from '@/admin/patterns/confirm-dialog';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { formatPhone } from '@/admin/lib/formatters';
import {
    didNotHappenDescription,
    isPastDue,
    stepTitle,
    teamCancelDescription,
    textsOff,
} from '@/admin/lib/appointment-status';
import type { Appointment, NoAccount, Transition } from './appointment';

function fireTransition(
    appointmentId: number,
    target: string,
    reason: string | undefined,
    setBusy: (busy: boolean) => void,
): void {
    router.post(
        `/dashboard/v2/appointments/${String(appointmentId)}/transition`,
        reason ? { status: target, reason } : { status: target },
        {
            preserveScroll: true,
            // One click, one move: a second click while the first is on its way would come back as a 422.
            onStart: () => {
                setBusy(true);
            },
            onFinish: () => {
                setBusy(false);
            },
            onSuccess: () => {
                toast.success('Appointment updated');
            },
            onError: (errors) => {
                toast.error(Object.values(errors)[0] ?? 'Transition failed');
            },
        },
    );
}

/** A customer who texted STOP hears nothing the team does by text: the dialogs say to call them, at this number. */
function callAtOf(noAccount: NoAccount | null): string | null {
    if (!noAccount?.texts_off) return null;
    return noAccount.phone ? formatPhone(noAccount.phone) : 'the number they booked with';
}

interface Context {
    appointment: Appointment;
    noAccount: NoAccount | null;
    laterDay: boolean;
    callAt: string | null;
}

/** Cancelling and declining tell both sides and say why, so the record answers the question later. */
function endingQuestion(t: Transition, c: Context): ConfirmOptions & { reason: NonNullable<ConfirmOptions['reason']> } {
    // A visit whose hour has passed is closed as not done: its time is gone, not opened up.
    const didNotHappen = t.value === 'cancelled' && isPastDue(c.appointment.status, c.appointment.scheduled_at);
    let title = 'Cancel this appointment?';
    if (t.value === 'declined') title = 'Decline this appointment?';
    else if (didNotHappen) title = 'The visit didn’t happen?';
    return {
        title,
        description: didNotHappen
            ? didNotHappenDescription(c.appointment.scheduled_at, new Date(), c.callAt)
            : teamCancelDescription(c.appointment.scheduled_at, c.callAt),
        confirmLabel: t.label,
        cancelLabel: 'Keep it',
        variant: 'danger',
        reason: {
            label: 'Why? Only the team sees this.',
            placeholder: didNotHappen
                ? 'e.g. The customer called: nobody came on the day'
                : 'e.g. The customer called to say the fence is already fixed',
        },
    };
}

function stepDescription(c: Context): string {
    if (c.callAt) return textsOff(c.callAt);
    if (c.noAccount?.how === 'text') {
        return 'They booked by texting the pro’s line, so they get a text from it right away, even at night.';
    }
    if (c.noAccount) {
        return 'The customer has no account and no text conversation with the pro, so nobody is told. Call them if they need to know.';
    }
    return 'They hear it right away, by email and on their phone, even at night.';
}

/** On the way and started reach the customer right away, quiet hours or not: nobody sends them by accident. */
function stepQuestion(t: Transition, c: Context): ConfirmOptions {
    return {
        title: stepTitle(t.value === 'on_route' ? 'on_route' : 'in_progress', c.callAt),
        description: stepDescription(c),
        confirmLabel: t.label,
        cancelLabel: 'Not now',
        variant: 'info',
        // The customer is called, not told: the sign the "Call, don't text" label carries.
        icon: c.callAt ? <IconMessageCircleOff size={20} aria-hidden /> : undefined,
    };
}

/** Completing tells a customer who has an account; one who booked by text is not messaged. */
function completeQuestion(t: Transition, c: Context): ConfirmOptions {
    return {
        title: 'Mark this appointment as completed?',
        description:
            (c.laterDay ? 'This job is booked for a later day. ' : '') +
            (c.noAccount
                ? 'It moves to the completed jobs. This can’t be undone.'
                : 'The customer is told the job is done, and can rate it. This can’t be undone.'),
        confirmLabel: t.label,
        cancelLabel: 'Not yet',
        variant: c.laterDay ? 'danger' : 'info',
    };
}

/** Moves the booking along, asking first where the move tells someone or can't be undone. */
export function useTransitions(
    appointment: Appointment,
    noAccount: NoAccount | null,
    laterDay: boolean,
): { moving: boolean; ConfirmDialog: ReactElement; run: (t: Transition) => void } {
    const { confirm, ask, ConfirmDialog } = useConfirm();
    const [moving, setMoving] = React.useState(false);
    const c: Context = { appointment, noAccount, laterDay, callAt: callAtOf(noAccount) };

    const run = async (t: Transition): Promise<void> => {
        if (t.value === 'cancelled' || t.value === 'declined') {
            const reason = await ask(endingQuestion(t, c));
            if (reason !== null) fireTransition(appointment.id, t.value, reason, setMoving);
            return;
        }
        let question: ConfirmOptions | null = null;
        if (t.value === 'on_route' || t.value === 'in_progress') question = stepQuestion(t, c);
        else if (t.value === 'completed') question = completeQuestion(t, c);
        if (question && !(await confirm(question))) return;
        fireTransition(appointment.id, t.value, undefined, setMoving);
    };

    return {
        moving,
        ConfirmDialog,
        run: (t: Transition) => {
            void run(t);
        },
    };
}
