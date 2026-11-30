import { useCallback, useRef, useState, type Dispatch, type SetStateAction } from 'react';
import { NO_SCHEDULING, type ChatThread, type SchedulingData, type SchedulingReply } from './types';

/** Where a reply came from: a thread opened, a message sent, or the background refresh. */
type ReplySource = 'load' | 'send' | 'poll';

export interface Scheduling {
    scheduling: SchedulingData;
    setScheduling: Dispatch<SetStateAction<SchedulingData>>;
    showSuccessModal: boolean;
    setShowSuccessModal: Dispatch<SetStateAction<boolean>>;
    absorb: (reply: SchedulingReply, chatId: number | string | undefined, source: ReplySource) => void;
}

interface Threads {
    initialChats: ChatThread[];
    setCurrentChat: Dispatch<SetStateAction<ChatThread | null>>;
    setChats: Dispatch<SetStateAction<ChatThread[]>>;
}

function proposedTimes(reply: SchedulingReply, source: ReplySource): SchedulingData['proposed_times'] | undefined {
    const offered = (reply.proposed_times?.length ?? 0) > 0;
    if (offered && (source === 'send' || !reply.scheduling_complete)) return reply.proposed_times ?? null;

    // Opening a thread shows only what is still on offer; the other sources leave the times as they were.
    return source === 'load' ? null : undefined;
}

/** The booking side of the portal chat: times on offer, the chosen pro, and the booked visit. */
export function useScheduling({ initialChats, setCurrentChat, setChats }: Threads): Scheduling {
    const [scheduling, setScheduling] = useState<SchedulingData>(NO_SCHEDULING);
    const [showSuccessModal, setShowSuccessModal] = useState(false);
    const shownAppointmentIdsRef = useRef(new Set(initialChats.map((c) => c.appointment_id).filter(Boolean)));

    const applyAppointment = useCallback(
        (appointmentId: number, chatId: number | string | undefined, contractorThreadId: string | null) => {
            setScheduling((prev) => ({
                ...prev,
                scheduling_complete: true,
                appointment_id: appointmentId,
                contractor_thread_id: contractorThreadId ?? prev.contractor_thread_id,
            }));
            setCurrentChat((prev) => {
                if (prev) return { ...prev, appointment_id: appointmentId };
                return chatId ? { id: chatId, appointment_id: appointmentId } : prev;
            });
            if (chatId) {
                setChats((prev) => prev.map((c) => (c.id === chatId ? { ...c, appointment_id: appointmentId } : c)));
            }
        },
        [setCurrentChat, setChats],
    );

    const absorb = useCallback(
        (reply: SchedulingReply, chatId: number | string | undefined, source: ReplySource) => {
            const times = proposedTimes(reply, source);
            if (times !== undefined) setScheduling((prev) => ({ ...prev, proposed_times: times }));
            const option = reply.selected_option;
            if (option) setScheduling((prev) => ({ ...prev, selected_option: option }));

            const appointmentId = reply.appointment_id;
            if (!reply.scheduling_complete || !appointmentId) return;
            applyAppointment(appointmentId, chatId, reply.contractor_thread_id ?? null);
            // A booking found by the background refresh is not announced again.
            if (source === 'poll' || shownAppointmentIdsRef.current.has(appointmentId)) return;
            shownAppointmentIdsRef.current.add(appointmentId);
            setShowSuccessModal(true);
        },
        [applyAppointment],
    );

    return { scheduling, setScheduling, showSuccessModal, setShowSuccessModal, absorb };
}
