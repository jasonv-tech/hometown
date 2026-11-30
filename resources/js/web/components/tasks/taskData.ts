import type { CrmTask } from '@/types/crm';

export interface TaskBuckets {
    overdue: CrmTask[];
    today: CrmTask[];
    upcoming: CrmTask[];
    completed: CrmTask[];
}

export interface TaskStats {
    overdue: number;
    today: number;
    upcoming: number;
    completed: number;
    total: number;
}

export interface TaskFormData {
    title: string;
    description: string;
    due_date: string;
    priority: 'low' | 'normal' | 'high' | 'urgent';
    channel_hint: 'none' | 'call' | 'sms' | 'email' | 'visit';
}

export const EMPTY_TASK_FORM: TaskFormData = {
    title: '',
    description: '',
    due_date: '',
    priority: 'normal',
    channel_hint: 'none',
};

export type SnoozeOption = 'hour' | 'tomorrow' | 'next_week';
