import type { ReactElement } from 'react';
import { useCallback, useMemo, useState } from 'react';
import { Plus, CheckCircle2, AlertTriangle, CalendarClock, CalendarDays, ListChecks } from 'lucide-react';
import { motion } from 'framer-motion';
import { PageShell } from '@/components/layouts/PageShell';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { Button } from '@/components/ui/button';
import { usePageProps } from '@/hooks/usePageProps';
import { fadeIn } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import type { CrmTask } from '@/types/crm';
import EmptyState from '@/components/ui/EmptyState';
import { CompletedSection, Lane } from '@/web/components/tasks/Lanes';
import type { SnoozeOption, TaskBuckets, TaskStats } from '@/web/components/tasks/taskData';
import { TaskForm } from '@/web/components/tasks/TaskForm';
import { useTaskLanes } from '@/web/components/tasks/useTaskLanes';

const NO_TASKS: TaskBuckets = { overdue: [], today: [], upcoming: [], completed: [] };
const NO_STATS: TaskStats = { overdue: 0, today: 0, upcoming: 0, completed: 0, total: 0 };

function TaskStatsRow({ stats }: { stats: TaskStats }): ReactElement {
    return (
        <motion.div
            className="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4"
            variants={fadeIn}
            initial="hidden"
            animate="visible"
        >
            {/* Red only when something is late; a zero is good news. */}
            <KpiStatCard
                label="Overdue"
                value={stats.overdue}
                icon={AlertTriangle}
                accentColor={stats.overdue > 0 ? 'rose' : 'emerald'}
            />
            <KpiStatCard label="Due today" value={stats.today} icon={CalendarClock} accentColor="blue" />
            <KpiStatCard label="Coming up" value={stats.upcoming} icon={CalendarDays} accentColor="indigo" />
            <KpiStatCard label="Done" value={stats.completed} icon={CheckCircle2} accentColor="emerald" />
        </motion.div>
    );
}

/** The earliest due first; a task with no due date last. */
const byDue = (a: CrmTask, b: CrmTask): number => {
    if (!a.due_at) return 1;
    if (!b.due_at) return -1;
    return new Date(a.due_at).getTime() - new Date(b.due_at).getTime();
};

interface LanesProps {
    lanes: TaskBuckets;
    onComplete: (id: number) => void;
    onSnooze: (id: number, option: SnoozeOption) => void;
}

/** Three lanes; with nothing open at all, one empty state instead of three empty lanes. */
function OpenLanes({ lanes, onComplete, onSnooze }: LanesProps): ReactElement {
    const overdue = useMemo(() => [...lanes.overdue].sort(byDue), [lanes.overdue]);
    if (overdue.length + lanes.today.length + lanes.upcoming.length === 0) {
        return (
            <EmptyState
                icon={<ListChecks className="h-6 w-6" />}
                title="No open tasks"
                description="Calls to return, quotes to follow up: add one with New task, and it lands in its lane by its due date."
            />
        );
    }
    const handlers = { onComplete, onSnooze };
    return (
        <motion.div
            className="grid grid-cols-1 gap-3 lg:grid-cols-3"
            variants={fadeIn}
            initial="hidden"
            animate="visible"
        >
            <Lane
                title="Overdue"
                count={overdue.length}
                badgeClassName={
                    overdue.length > 0 ? 'border-destructive/30 bg-destructive/10 text-danger-ink' : undefined
                }
                accentBorder="border-destructive"
                tasks={overdue}
                {...handlers}
            />
            <Lane
                title="Today"
                count={lanes.today.length}
                badgeClassName="border-info/30 bg-info/10 text-info-ink"
                accentBorder="border-info"
                tasks={lanes.today}
                {...handlers}
            />
            <Lane
                title="Upcoming"
                count={lanes.upcoming.length}
                badgeClassName="border-border bg-muted/60 text-muted-foreground"
                accentBorder="border-muted-foreground/40"
                tasks={lanes.upcoming}
                {...handlers}
            />
        </motion.div>
    );
}

export default function ContractorTasks({ user, profileContext }: PortalPageProps): ReactElement {
    const stats = usePageProps<TaskStats>('stats', NO_STATS);
    const { lanes, complete, snooze } = useTaskLanes(usePageProps<TaskBuckets>('tasks', NO_TASKS));
    const [showForm, setShowForm] = useState(() => new URLSearchParams(window.location.search).get('new') === '1');
    const close = useCallback(() => {
        setShowForm(false);
    }, []);

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-tasks"
            eyebrow="WORK"
            title="Tasks"
            subtitle="Follow-ups and to-dos, by due date."
            breadcrumbs={[{ label: 'Dashboard', href: '/portal/contractor' }, { label: 'Tasks' }]}
            actions={
                <Button
                    onClick={() => {
                        setShowForm(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    New task
                </Button>
            }
        >
            {showForm ? (
                <motion.div variants={fadeIn} initial="hidden" animate="visible">
                    <TaskForm onClose={close} />
                </motion.div>
            ) : null}
            <TaskStatsRow stats={stats} />
            <OpenLanes lanes={lanes} onComplete={complete} onSnooze={snooze} />
            <CompletedSection completed={lanes.completed} onComplete={complete} onSnooze={snooze} />
        </PageShell>
    );
}
