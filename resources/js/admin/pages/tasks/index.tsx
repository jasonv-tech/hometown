import type { ReactElement } from 'react';
import { Head, router } from '@inertiajs/react';
import { ListChecks, AlertTriangle, CalendarClock, CalendarDays, CheckCircle2, Plus } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { StatCard } from '@/admin/patterns/stat-card';
import { EmptyState } from '@/admin/patterns/empty-state';
import { TaskFilters, filtersOnOf } from '@/admin/features/tasks/TaskFilters';
import { Board, CompletedTasks } from '@/admin/features/tasks/TaskParts';
import type { Filters, Stats, TasksProps } from '@/admin/features/tasks/types';

const newTask = (): void => {
    router.visit('/dashboard/v2/tasks/create');
};

/** No row of zeros over an empty list; overdue is red only when something is. */
function TaskStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <StatCard label="All tasks" value={stats.total} icon={ListChecks} tone="primary" />
            <StatCard
                label="Overdue"
                value={stats.overdue}
                icon={AlertTriangle}
                tone={stats.overdue > 0 ? 'destructive' : 'neutral'}
            />
            <StatCard label="Due today" value={stats.due_today} icon={CalendarClock} tone="warning" />
            <StatCard label="Done this week" value={stats.completed_week} icon={CheckCircle2} tone="success" />
        </div>
    );
}

function NoTasks({ filters }: { filters: Filters }): ReactElement {
    const narrowed = filtersOnOf(filters) > 0 || !!filters.search;
    return (
        <EmptyState
            icon={CalendarDays}
            title={narrowed ? 'No tasks match these filters' : 'No tasks yet'}
            description={
                narrowed
                    ? 'Change or clear a filter to see more.'
                    : 'Calls to return and follow-ups to make: create one, and it lands in its lane by its due date.'
            }
            action={
                <Button onClick={newTask}>
                    <Plus className="size-4" /> New task
                </Button>
            }
            className="mt-6"
        />
    );
}

export default function TasksIndex({
    tasks,
    completed_tasks,
    stats,
    assignees,
    companies,
    filters,
}: TasksProps): ReactElement {
    const any = tasks.length > 0 || completed_tasks.length > 0;
    return (
        <>
            <Head title="Tasks" />
            <Shell
                breadcrumbs={[{ label: 'Tasks' }]}
                title="Tasks"
                actions={
                    <Button onClick={newTask}>
                        <Plus className="size-4" />
                        New task
                    </Button>
                }
            >
                {stats.total > 0 ? <TaskStats stats={stats} /> : null}
                <TaskFilters filters={filters} assignees={assignees} companies={companies} />
                {/* With no task at all, the one empty state below instead of three empty lanes. */}
                {any ? <Board tasks={tasks} /> : null}
                {completed_tasks.length > 0 ? <CompletedTasks tasks={completed_tasks} /> : null}
                {any ? null : <NoTasks filters={filters} />}
            </Shell>
        </>
    );
}
