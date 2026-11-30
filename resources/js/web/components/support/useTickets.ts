import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';
import type { Ticket, TicketDetail } from './ticketStatus';

interface ListReply {
    success: boolean;
    tickets: Ticket[];
}

interface DetailReply {
    success: boolean;
    ticket: TicketDetail;
}

export interface Tickets {
    tickets: Ticket[];
    loading: boolean;
    statusFilter: string;
    setStatusFilter: (filter: string) => void;
    selected: TicketDetail | null;
    refresh: () => Promise<void>;
    open: (ticketId: number) => Promise<void>;
}

/** The person's tickets under the chosen status, and the one open on the right. */
export function useTickets(): Tickets {
    const [tickets, setTickets] = useState<Ticket[]>([]);
    const [loadedFilter, setLoadedFilter] = useState<string | null>(null);
    const [statusFilter, setStatusFilter] = useState('all');
    const [selected, setSelected] = useState<TicketDetail | null>(null);

    const refresh = useCallback(async () => {
        try {
            const params = statusFilter !== 'all' ? { status: statusFilter } : {};
            const response = await axios.get<ListReply>('/portal/api/support', { params });
            if (response.data.success) setTickets(response.data.tickets);
        } catch {
            // The list stays as it was; the next filter or action tries again.
        } finally {
            setLoadedFilter(statusFilter);
        }
    }, [statusFilter]);

    useEffect(() => {
        const first = setTimeout(() => void refresh(), 0);
        return () => {
            clearTimeout(first);
        };
    }, [refresh]);

    const open = useCallback(async (ticketId: number) => {
        try {
            const response = await axios.get<DetailReply>(`/portal/api/support/${String(ticketId)}`);
            if (response.data.success) setSelected(response.data.ticket);
        } catch {
            // The ticket on the right stays as it was.
        }
    }, []);

    return { tickets, loading: loadedFilter !== statusFilter, statusFilter, setStatusFilter, selected, refresh, open };
}
