export type Priority = 'low' | 'normal' | 'high' | 'urgent';

interface RelatedEntity {
    type: string;
    id: number;
    label: string;
    url: string;
}

interface Assignee {
    id: number;
    name: string;
    initials: string;
}

export interface TaskEntry {
    id: number;
    title: string;
    priority: Priority;
    due_date: string;
    completed_at: string | null;
    assignee: Assignee | null;
    company: { id: number; name: string } | null;
    related: RelatedEntity | null;
    created_at: string;
}

export interface Stats {
    total: number;
    overdue: number;
    due_today: number;
    completed_week: number;
}

export interface AssigneeOption {
    id: number;
    name: string;
}
export interface CompanyOption {
    id: number;
    name: string;
}

export interface Filters {
    assignee_id?: string | undefined;
    priority?: string | undefined;
    company_id?: string | undefined;
    date_from?: string | undefined;
    date_to?: string | undefined;
    search?: string | undefined;
}

export interface TasksProps {
    tasks: TaskEntry[];
    completed_tasks: TaskEntry[];
    stats: Stats;
    assignees: AssigneeOption[];
    companies: CompanyOption[];
    filters: Filters;
}

export const PRIORITY_CONFIG: Record<
    Priority,
    { label: string; tone: 'neutral' | 'info' | 'warning' | 'destructive' }
> = {
    low: { label: 'Low', tone: 'neutral' },
    normal: { label: 'Normal', tone: 'info' },
    high: { label: 'High', tone: 'warning' },
    urgent: { label: 'Urgent', tone: 'destructive' },
};

export type LaneKey = 'overdue' | 'today' | 'upcoming';

export interface Lane {
    key: LaneKey;
    tone: 'destructive' | 'warning' | 'info';
    label: string;
    borderClass: string;
    dotClass: string;
}

export const LANES: Lane[] = [
    {
        key: 'overdue',
        tone: 'destructive',
        label: 'Overdue',
        borderClass: 'border-t-[hsl(var(--v2-destructive))]',
        dotClass: 'bg-[hsl(var(--v2-destructive))]',
    },
    {
        key: 'today',
        tone: 'warning',
        label: 'Today',
        borderClass: 'border-t-[hsl(var(--v2-warning))]',
        dotClass: 'bg-[hsl(var(--v2-warning))]',
    },
    {
        key: 'upcoming',
        tone: 'info',
        label: 'Upcoming',
        borderClass: 'border-t-[hsl(var(--v2-info))]',
        dotClass: 'bg-[hsl(var(--v2-info))]',
    },
];

function classifyTask(task: TaskEntry): LaneKey {
    const now = new Date();
    const todayStr = `${String(now.getFullYear())}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    if (task.due_date < todayStr) return 'overdue';
    if (task.due_date === todayStr) return 'today';
    return 'upcoming';
}

/** The open tasks by lane: past their day, due today, and still ahead. */
export function byLane(tasks: TaskEntry[]): Record<LaneKey, TaskEntry[]> {
    const grouped: Record<LaneKey, TaskEntry[]> = { overdue: [], today: [], upcoming: [] };
    for (const task of tasks) grouped[classifyTask(task)].push(task);
    return grouped;
}
