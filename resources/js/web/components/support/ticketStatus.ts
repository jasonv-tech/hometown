// "In progress" means the team answered and waits on the person: to them, it is answered.
export const STATUS_FILTERS = [
    { value: 'all', label: 'All' },
    { value: 'open', label: 'Open' },
    { value: 'in_progress', label: 'Answered' },
    { value: 'resolved', label: 'Resolved' },
    { value: 'closed', label: 'Closed' },
];

export const STATUS_COLORS: Record<string, string | undefined> = {
    open: 'bg-status-scheduled/10 text-status-scheduled border-status-scheduled/20',
    // The darker amber of "Waiting for your pro": the status color on its own tint read 1.9:1.
    in_progress: 'bg-muted text-warning-ink border-border',
    // The darker green: the status color on its own tint read 3:1.
    resolved: 'bg-success/10 text-success-ink border-success/30',
    closed: 'bg-muted text-muted-foreground border-border',
    cancelled: 'bg-muted text-muted-foreground border-border',
};

export const STATUS_LABELS: Record<string, string | undefined> = {
    open: 'Open',
    in_progress: 'Answered',
    resolved: 'Resolved',
    closed: 'Closed',
    cancelled: 'Cancelled',
};

/** What a ticket that takes no more replies says, in words rather than its status code. */
export const CLOSED_NOTES: Record<string, string | undefined> = {
    resolved: 'Our team marked this ticket resolved. For anything else, open a new ticket.',
    closed: 'This ticket is closed. For anything else, open a new ticket.',
    cancelled: 'You cancelled this ticket. For anything else, open a new ticket.',
};

export interface Ticket {
    id: number;
    subject: string;
    message: string;
    status: string;
    created_at: string;
    updated_at: string;
}

export interface TicketMessage {
    id: number;
    message: string;
    is_from_support: boolean;
    created_at: string;
    user?: { first_name: string | null; last_name: string | null } | null;
}

export interface TicketDetail extends Ticket {
    messages?: TicketMessage[];
}

/** Open and answered tickets take replies; the rest are done. */
export function takesReplies(ticket: Ticket): boolean {
    return ['open', 'in_progress'].includes(ticket.status);
}
