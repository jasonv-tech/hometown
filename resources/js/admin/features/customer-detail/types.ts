import type { ElementType } from 'react';
import { BarChart3, Calendar, FileText, ListTodo, StickyNote } from 'lucide-react';

export interface UserData {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    created_at: string | null;
}

export interface AggregateStats {
    /** The finished jobs' prices, from the account and every pro's record of this customer. */
    work_done_cents: number;
    /** Finished jobs that figure leaves out until their pro gives what was charged. */
    unpriced_jobs?: number;
    avg_health_score: number | null;
    avg_churn_risk: number | null;
    total_deals: number;
    total_appointments: number;
    lifecycle_stages: string[];
}

export interface CompanyEntry {
    id: number;
    name: string;
    lifecycle_stage: string | null;
    lifecycle_stage_label: string | null;
}

export interface DealEntry {
    id: number;
    title: string;
    stage: string;
    stage_label: string;
    stage_color: string;
    value_cents: number | null;
    company_id: number;
    customer: { id: number; first_name: string; last_name: string } | null;
    owner: { id: number; name: string } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface AppointmentEntry {
    id: number;
    scheduled_at: string | null;
    status: string | number;
    service: string;
    contractor: string;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
}

export interface TaskEntry {
    id: number;
    title: string;
    priority: string | null;
    priority_label: string | null;
    priority_color: string | null;
    due_at: string | null;
    is_completed: boolean;
    is_overdue: boolean;
    assignee: { id: number; name: string } | null;
    company_id: number;
    created_at: string | null;
}

export interface NoteEntry {
    id: number;
    body: string;
    author_user_id: number | null;
    created_at: string;
}

export interface TagEntry {
    id: number;
    name: string;
}

export interface TimelineEntry {
    id: number;
    kind: string;
    summary: string;
    actor: { id: number; name: string } | null;
    occurred_at: string | null;
    payload: Record<string, unknown> | null;
}

export interface CustomerDetailProps {
    user: UserData;
    aggregate: AggregateStats;
    companies: CompanyEntry[];
    deals: { data: DealEntry[] };
    appointments: AppointmentEntry[];
    tasks: { data: TaskEntry[] };
    notes: NoteEntry[];
    tags: TagEntry[];
    timeline: { data: TimelineEntry[] };
}

export const KIND_COLORS: Record<string, string> = {
    deal_created: 'bg-[hsl(var(--v2-primary))]',
    deal_stage_changed: 'bg-[hsl(var(--v2-info))]',
    deal_won: 'bg-[hsl(var(--v2-success))]',
    deal_lost: 'bg-[hsl(var(--v2-destructive))]',
    appointment_booked: 'bg-[hsl(var(--v2-primary))]',
    appointment_completed: 'bg-[hsl(var(--v2-success))]',
    appointment_cancelled: 'bg-[hsl(var(--v2-destructive))]',
    task_created: 'bg-[hsl(var(--v2-warning))]',
    task_completed: 'bg-[hsl(var(--v2-success))]',
    note_added: 'bg-[hsl(var(--v2-info))]',
    email_sent: 'bg-[hsl(var(--v2-primary))]',
    sms_sent: 'bg-[hsl(var(--v2-info))]',
    payment_received: 'bg-[hsl(var(--v2-success))]',
    quote_sent: 'bg-[hsl(var(--v2-warning))]',
};

export const STAGE_TONE: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'destructive' | 'neutral'> = {
    new: 'info',
    contacted: 'primary',
    estimated: 'warning',
    proposal_sent: 'primary',
    won: 'success',
    lost: 'destructive',
    stalled: 'neutral',
};

export const PRIORITY_TONE: Record<string, 'neutral' | 'info' | 'warning' | 'destructive'> = {
    low: 'neutral',
    normal: 'info',
    high: 'warning',
    urgent: 'destructive',
};

export const LIFECYCLE_TONE: Record<string, 'info' | 'success' | 'primary' | 'warning' | 'destructive'> = {
    lead: 'info',
    active: 'success',
    customer: 'primary',
    dormant: 'warning',
    churned: 'destructive',
};

/** The stage names the pros see in their portal. */
export const LIFECYCLE_LABEL: Record<string, string> = {
    lead: 'Not booked yet',
    active: 'Job booked',
    customer: 'Past customer',
    dormant: 'Gone quiet',
    churned: 'Lost',
};

export type TabId = 'overview' | 'appointments' | 'quotes' | 'messages' | 'notes';

export const TABS: { id: TabId; label: string; icon: ElementType }[] = [
    { id: 'overview', label: 'Overview', icon: BarChart3 },
    { id: 'appointments', label: 'Appointments', icon: Calendar },
    { id: 'quotes', label: 'Deals', icon: FileText },
    { id: 'messages', label: 'Tasks', icon: ListTodo },
    { id: 'notes', label: 'Notes', icon: StickyNote },
];
