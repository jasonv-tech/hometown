// Human labels for the raw enum values stored in the DB, so a slug ("in_progress") never reaches the UI. An unknown
// status falls back to the Title-Cased slug.
const STATUS_LABEL: Record<string, string> = {
    open: 'Open',
    pending: 'Pending reply',
    in_progress: 'In progress',
    replied: 'Awaiting customer',
    resolved: 'Resolved',
    closed: 'Closed',
};

const PRIORITY_LABEL: Record<string, string> = {
    urgent: 'Urgent',
    high: 'High',
    medium: 'Medium',
    low: 'Low',
};

function humanize(slug: string): string {
    return slug
        .split(/[_-]/)
        .filter(Boolean)
        .map((w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase())
        .join(' ');
}

export const prettyStatus = (status: string): string => STATUS_LABEL[status] ?? humanize(status);

export const prettyPriority = (priority: string): string => PRIORITY_LABEL[priority] ?? humanize(priority);

export const isSettled = (status: string): boolean => status === 'resolved' || status === 'closed';
