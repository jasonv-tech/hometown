import { toast } from 'sonner';
import type { Confirm } from '@/components/ui/ConfirmDialog';

type Ask = Confirm['confirm'];
import { cancelAppointment } from './requests';
import type { AppointmentDTO, AppointmentFacts } from './types';

function question(appointment: AppointmentDTO, facts: AppointmentFacts) {
    if (facts.pastDue) {
        return {
            title: 'The visit didn’t happen?',
            description: `We’ll tell ${facts.proName} it didn’t happen and take it off the calendar. This can’t be undone.`,
            confirmLabel: 'It didn’t happen',
            cancelLabel: 'Go back',
            variant: 'warning' as const,
        };
    }
    // The time opens up only while it is ahead: on the day, after its hour, it is gone.
    const ahead = appointment.scheduled_at !== null && new Date(appointment.scheduled_at).getTime() > Date.now();
    return {
        title: 'Cancel this appointment?',
        description: ahead
            ? `${facts.ProName} gets a message, and the time opens up again. This can’t be undone.`
            : `${facts.ProName} gets a message. This can’t be undone.`,
        confirmLabel: 'Cancel appointment',
        // Not a second "Cancel" beside "Cancel appointment".
        cancelLabel: 'Keep it',
        variant: 'danger' as const,
    };
}

/** Cancels, or takes off the calendar a visit that never happened, after asking. */
export function cancellerFor(appointment: AppointmentDTO, facts: AppointmentFacts, confirm: Ask): () => void {
    const run = async (): Promise<void> => {
        if (!(await confirm(question(appointment, facts)))) return;
        if (await cancelAppointment(appointment.id)) {
            toast.success(facts.pastDue ? 'Taken off the calendar' : 'Appointment cancelled');
            setTimeout(() => {
                window.location.reload();
            }, 400);
            return;
        }
        toast.error(
            facts.pastDue
                ? 'We couldn’t take it off the calendar. Try again.'
                : 'We couldn’t cancel this appointment. Try again.',
        );
    };
    return () => {
        void run();
    };
}
