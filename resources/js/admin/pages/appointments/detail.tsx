import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { appointmentSource, appointmentStatus, isPastDue } from '@/admin/lib/appointment-status';
import { AddressCard } from '@/admin/features/appointment-detail/AddressCard';
import type { Appointment, AppointmentDetailProps } from '@/admin/features/appointment-detail/appointment';
import { HistoryCard, HomieChatCard, JobChatCard } from '@/admin/features/appointment-detail/ChatCards';
import { JobCard, endedBecauseOf } from '@/admin/features/appointment-detail/JobCard';
import { RelatedCard } from '@/admin/features/appointment-detail/RelatedCard';
import { StatusActions } from '@/admin/features/appointment-detail/StatusActions';
import { useTransitions } from '@/admin/features/appointment-detail/transitions';

function StatusLine({ appointment, statusLabel }: { appointment: Appointment; statusLabel: string }): ReactElement {
    return (
        <span className="inline-flex flex-wrap items-center gap-2">
            <Badge tone={appointmentStatus(appointment.status, appointment.scheduled_at).tone}>
                {isPastDue(appointment.status, appointment.scheduled_at) ? 'To close' : statusLabel}
            </Badge>
            {appointment.source ? <Badge tone="info">{appointmentSource(appointment.source)}</Badge> : null}
        </span>
    );
}

/** The two conversations: about the job with the customer, and the one with Homie that booked it. */
function Conversations({
    appointment,
    chat,
    aiChat,
}: {
    appointment: Appointment;
    chat: AppointmentDetailProps['chat'];
    aiChat: AppointmentDetailProps['ai_chat'];
}): ReactElement {
    return (
        <>
            {chat && chat.messages.length > 0 ? (
                <JobChatCard
                    chat={chat}
                    appointmentId={appointment.id}
                    canReply={appointment.company?.is_admin === true}
                />
            ) : null}
            {aiChat && aiChat.messages.length > 0 ? <HomieChatCard chat={aiChat} /> : null}
        </>
    );
}

export default function AppointmentDetail(props: AppointmentDetailProps): ReactElement {
    const { appointment, customer_without_account: noAccount, later_day } = props;
    const { moving, ConfirmDialog, run } = useTransitions(appointment, noAccount, later_day);
    const title = `Appointment #${String(appointment.id)}`;
    return (
        <>
            <Head title={title} />
            {ConfirmDialog}
            <Shell
                breadcrumbs={[
                    { label: 'Appointments', href: '/dashboard/v2/appointments' },
                    { label: `#${String(appointment.id)}` },
                ]}
                title={title}
                subtitle={<StatusLine appointment={appointment} statusLabel={props.current_status_label} />}
                actions={
                    <StatusActions
                        transitions={props.allowed_transitions}
                        laterDay={later_day}
                        moving={moving}
                        onRun={run}
                    />
                }
            >
                {/* Each card as tall as what it holds: stretched to the Related card, the job's card was half empty. */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-start">
                    <JobCard
                        appointment={appointment}
                        selected_package={props.selected_package}
                        endedBecause={endedBecauseOf(appointment, props.team_note)}
                    />
                    <RelatedCard
                        appointment={appointment}
                        noAccount={noAccount}
                        canReassign={props.can_reassign}
                        companies={props.assignable_companies}
                        drafts={props.related_drafts}
                    />
                    <AddressCard appointment={appointment} noAccount={noAccount} area={props.area} />
                    <Conversations appointment={appointment} chat={props.chat} aiChat={props.ai_chat} />
                    <HistoryCard history={props.history} />
                </div>
            </Shell>
        </>
    );
}
