import type { ReactElement } from 'react';

type BadgeColor = 'blue' | 'indigo' | 'teal' | 'orange' | 'green' | 'gray';
type BadgeSize = 'xs' | 'sm' | 'md';

interface StatusLook {
    label: string;
    color: BadgeColor;
    pulse: boolean;
}

const SCHEDULED: StatusLook = { label: 'Scheduled', color: 'blue', pulse: false };

const statusConfig: Record<string, StatusLook | undefined> = {
    scheduled: SCHEDULED,
    on_route: { label: 'On Route', color: 'indigo', pulse: true },
    arrived: { label: 'Arrived', color: 'teal', pulse: true },
    in_progress: { label: 'In Progress', color: 'orange', pulse: true },
    completed: { label: 'Completed', color: 'green', pulse: false },
    cancelled: { label: 'Cancelled', color: 'gray', pulse: false },
};

const colorClasses: Record<BadgeColor, string> = {
    blue: 'bg-blue-500/15 text-blue-600',
    indigo: 'bg-indigo-500/15 text-indigo-500',
    teal: 'bg-teal-500/15 text-teal-600',
    orange: 'bg-muted text-amber-600',
    green: 'bg-green-500/15 text-green-600',
    gray: 'bg-gray-500/15 text-gray-500',
};

const dotColorClasses: Record<BadgeColor, string> = {
    blue: 'bg-blue-500',
    indigo: 'bg-indigo-500',
    teal: 'bg-teal-500',
    orange: 'bg-amber-500',
    green: 'bg-green-500',
    gray: 'bg-gray-400',
};

const sizeClasses: Record<BadgeSize, string> = {
    xs: 'text-xs px-1.5 py-0.5 gap-1',
    sm: 'text-xs px-2 py-1 gap-1.5',
    md: 'text-xs px-3 py-1.5 gap-2',
};

const dotSizes: Record<BadgeSize, string> = {
    xs: 'w-1.5 h-1.5',
    sm: 'w-1.5 h-1.5',
    md: 'w-2 h-2',
};

/** A job's status as a small pill; an unknown status reads as scheduled. */
export default function ChatStatusBadge({
    status,
    size = 'sm',
}: {
    status: string | undefined;
    size?: BadgeSize;
}): ReactElement {
    const config = (status === undefined ? undefined : statusConfig[status]) ?? SCHEDULED;

    return (
        <span
            className={`inline-flex items-center rounded-full font-semibold tracking-wide whitespace-nowrap uppercase ${colorClasses[config.color]} ${sizeClasses[size]}`}
        >
            <span
                className={`${dotSizes[size]} rounded-full ${dotColorClasses[config.color]} ${config.pulse ? 'animate-pulse' : ''}`}
            />
            <span>{config.label}</span>
        </span>
    );
}
