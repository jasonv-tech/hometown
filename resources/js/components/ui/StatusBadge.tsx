import type { ReactElement } from 'react';
import { cn } from '@/lib/utils';

// Light theme: each status's own hue, darkened, for text that reads on its tint (the pure
// colors measured 2.3:1 for green on green). Dark theme: the pure color, which reads there.
const statusStyles: Record<string, string> = {
    // Appointment/Project statuses
    scheduled: 'bg-status-scheduled/10 text-status-scheduled dark:text-status-scheduled border-status-scheduled/20',
    on_route: 'bg-status-on-route/10 text-status-on-route dark:text-status-on-route border-status-on-route/20',
    'on-route': 'bg-status-on-route/10 text-status-on-route dark:text-status-on-route border-status-on-route/20',
    arrived: 'bg-muted text-status-arrived dark:text-status-arrived border-border',
    in_progress: 'bg-muted text-status-in-progress dark:text-status-in-progress border-border',
    'in-progress': 'bg-muted text-status-in-progress dark:text-status-in-progress border-border',
    completed: 'bg-status-completed/10 text-status-completed dark:text-status-completed border-status-completed/20',
    cancelled: 'bg-status-cancelled/10 text-status-cancelled dark:text-status-cancelled border-status-cancelled/20',
    canceled: 'bg-status-cancelled/10 text-status-cancelled dark:text-status-cancelled border-status-cancelled/20',
    pending: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    rescheduled:
        'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    // A confirmed job whose hour passed without being closed.
    past_due: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-200 border-border dark:border-amber-500',

    // Support ticket statuses
    open: 'bg-status-scheduled/10 text-status-scheduled dark:text-status-scheduled border-status-scheduled/20',
    resolved: 'bg-status-completed/10 text-status-completed dark:text-status-completed border-status-completed/20',
    closed: 'bg-muted text-muted-foreground border-border',

    // Quest/Gamification statuses
    active: 'bg-status-scheduled/10 text-status-scheduled dark:text-status-scheduled border-status-scheduled/20',
    claimed: 'bg-status-completed/10 text-status-completed dark:text-status-completed border-status-completed/20',
    expired: 'bg-muted text-muted-foreground border-border',

    // Priority levels
    low: 'bg-status-completed/10 text-status-completed dark:text-status-completed border-status-completed/20',
    medium: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    high: 'bg-status-cancelled/10 text-status-cancelled dark:text-status-cancelled border-status-cancelled/20',
    urgent: 'bg-status-cancelled/10 text-status-cancelled dark:text-status-cancelled border-status-cancelled/20',

    // Quote statuses
    draft: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-600',
    sent: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-600',
    viewed: 'bg-cyan-100 dark:bg-cyan-900/30 text-cyan-700 dark:text-cyan-300 border-cyan-300 dark:border-cyan-600',
    approved:
        'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',
    declined: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 border-red-300 dark:border-red-600',
    converted:
        'bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-300 border-violet-300 dark:border-violet-600',

    // Lead statuses
    new: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-600',
    qualifying: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    qualified:
        'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 border-green-300 dark:border-green-600',
    unqualified:
        'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-600',
    lost: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 border-red-300 dark:border-red-600',

    // Customer lifecycle: not booked yet, job booked, past customer, gone quiet, lost
    lead: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-600',
    booked: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',
    customer:
        'bg-slate-100 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-600',
    dormant: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    churned: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 border-red-300 dark:border-red-600',

    // Invoice statuses
    issued: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 border-blue-300 dark:border-blue-600',
    void: 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-300 dark:border-slate-600',
    paid: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',

    // Payment statuses
    succeeded:
        'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',
    failed: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 border-red-300 dark:border-red-600',
    refunded:
        'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-600',
    partially_refunded:
        'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-600',
    processing: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',

    // Deal stages
    contacted:
        'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border-indigo-300 dark:border-indigo-600',
    estimated: 'bg-muted dark:bg-amber-900/30 text-orange-700 dark:text-amber-300 border-border dark:border-amber-600',
    proposal_sent:
        'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300 border-purple-300 dark:border-purple-600',
    won: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',
    stalled: 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border-slate-300 dark:border-slate-600',

    // Invite statuses
    accepted:
        'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-300 dark:border-emerald-600',
};

const statusLabels: Record<string, string> = {
    scheduled: 'Scheduled',
    on_route: 'On the way',
    'on-route': 'On the way',
    arrived: 'Arrived',
    in_progress: 'In progress',
    'in-progress': 'In progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
    canceled: 'Cancelled',
    pending: 'Pending',
    rescheduled: 'Rescheduled',
    past_due: 'Past due',
    open: 'Open',
    resolved: 'Resolved',
    closed: 'Closed',
    active: 'Active',
    claimed: 'Claimed',
    expired: 'Expired',
    low: 'Low',
    medium: 'Medium',
    high: 'High',
    urgent: 'Urgent',

    // Quote statuses
    draft: 'Draft',
    sent: 'Sent',
    viewed: 'Viewed',
    approved: 'Approved',
    declined: 'Declined',
    converted: 'Converted',

    // Lead statuses
    new: 'New',
    qualifying: 'Qualifying',
    qualified: 'Qualified',
    unqualified: 'Unqualified',
    lost: 'Lost',

    // Customer lifecycle
    lead: 'Lead',
    booked: 'Job booked',
    customer: 'Customer',
    dormant: 'Dormant',
    churned: 'Churned',

    // Invoice statuses
    issued: 'Issued',
    void: 'Void',
    paid: 'Paid',

    // Payment statuses
    succeeded: 'Succeeded',
    failed: 'Failed',
    refunded: 'Refunded',
    partially_refunded: 'Partially refunded',
    processing: 'Processing',

    // Deal stages
    contacted: 'Contacted',
    estimated: 'Estimated',
    proposal_sent: 'Proposal sent',
    won: 'Won',
    stalled: 'Stalled',

    // Invite statuses
    accepted: 'Accepted',
};

interface StatusBadgeProps {
    /** As the server sends it; a record with no status yet sends null. */
    status: string | null | undefined;
    label?: string | undefined;
    size?: 'sm' | 'default' | 'lg' | undefined;
    className?: string | undefined;
}

/** The key a status is looked up by: "In Progress" and "in_progress" are the same. */
const keyOf = (status: string | null | undefined): string => (status ?? '').toLowerCase().replace(/\s+/g, '_');

function humanize(status: string | null | undefined): string {
    const words = (status ?? '').replace(/[_-]+/g, ' ').trim();
    return words ? words.charAt(0).toUpperCase() + words.slice(1) : 'Unknown';
}

/**
 * The badge key for a customer's stage. "active" means a job is booked, and
 * as a plain key it would take the blue of an active account, the same as a lead.
 */
export function lifecycleBadgeKey(stage: string | null | undefined): string {
    return stage === 'active' ? 'booked' : (stage ?? '');
}

/** A status as people read it: "in_progress" is "In progress". */
export function statusLabel(status: string | null | undefined): string {
    const normalized = keyOf(status);
    return statusLabels[normalized] || humanize(status);
}

export function StatusBadge({ status, label, size = 'default', className }: StatusBadgeProps): ReactElement {
    const normalizedStatus = keyOf(status);
    const style = statusStyles[normalizedStatus] || 'bg-muted text-muted-foreground border-border';
    // An unknown status reads as words, never as "partially_refunded".
    const displayLabel = label || statusLabels[normalizedStatus] || humanize(status);

    const sizeClasses: Record<string, string> = {
        sm: 'px-2 py-0.5 text-xs',
        default: 'px-2 md:px-3 py-0.5 md:py-1 text-xs md:text-xs',
        lg: 'px-3 py-1 text-xs md:text-sm',
    };

    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full border font-medium',
                sizeClasses[size],
                style,
                className,
            )}
        >
            {displayLabel}
        </span>
    );
}
