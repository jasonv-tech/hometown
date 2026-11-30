import { useState } from 'react';
import { toast } from 'sonner';
import { csrfToken } from '@/lib/csrf';
import type { CrmTask } from '@/types/crm';
import type { SnoozeOption, TaskBuckets } from './taskData';

const OPEN: (keyof TaskBuckets)[] = ['overdue', 'today', 'upcoming'];
const HOUR = 3_600_000;
const SNOOZE_MS: Record<SnoozeOption, number> = { hour: HOUR, tomorrow: 24 * HOUR, next_week: 7 * 24 * HOUR };

/** The open task with this id, and the lanes without it. */
function takeOut(lanes: TaskBuckets, id: number): [CrmTask | undefined, TaskBuckets] {
    const task = OPEN.flatMap((lane) => lanes[lane]).find((t) => t.id === id);
    const without = (list: CrmTask[]) => list.filter((t) => t.id !== id);
    return [
        task,
        { ...lanes, overdue: without(lanes.overdue), today: without(lanes.today), upcoming: without(lanes.upcoming) },
    ];
}

function patch(url: string, body?: unknown): void {
    fetch(url, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    }).catch(() => undefined);
}

/** The four lanes, moved at once when a task is done or snoozed; the server is told after. */
export function useTaskLanes(initial: TaskBuckets): {
    lanes: TaskBuckets;
    complete: (id: number) => void;
    snooze: (id: number, option: SnoozeOption) => void;
} {
    const [lanes, setLanes] = useState(initial);

    const complete = (id: number): void => {
        const [task, rest] = takeOut(lanes, id);
        if (!task) return;
        setLanes({
            ...rest,
            completed: [{ ...task, is_completed: true, completed_at: new Date().toISOString() }, ...rest.completed],
        });
        patch(`/portal/contractor/api/tasks/${String(id)}/complete`);
        toast.success('Task completed');
    };

    /** Moves to upcoming at once. */
    const snooze = (id: number, option: SnoozeOption): void => {
        const [task, rest] = takeOut(lanes, id);
        if (!task) return;
        setLanes({ ...rest, upcoming: [...rest.upcoming, { ...task, is_overdue: false }] });
        patch(`/portal/contractor/api/tasks/${String(id)}/snooze`, {
            until: new Date(Date.now() + SNOOZE_MS[option]).toISOString(),
        });
        toast.success('Task snoozed');
    };

    return { lanes, complete, snooze };
}
