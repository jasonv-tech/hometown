import { useState, type ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconAlertTriangle, IconChevronRight, IconCircleCheck } from '@/components/icons';
import { cn } from '@/lib/utils';
import type { CrmTaskLite } from '../types';
import { formatAppointmentTime } from '@/lib/formatters';

interface Props {
    tasks: CrmTaskLite[];
    overdue: number;
    /** Setup steps still to do. Setup lists them; this block only points there. */
    setupLeft?: number;
}

/**
 * TasksBlock: the tasks due, or "All clear". The setup steps are Setup's,
 * further down the page: with nothing due, the block says how many are left and
 * links there, instead of listing the same steps a second time.
 */
export function TasksBlock({ tasks, overdue, setupLeft = 0 }: Props): ReactElement {
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 4 }}>
            <Header overdue={overdue} />
            {tasks.length === 0 ? <AllClear setupLeft={setupLeft} /> : <TaskList tasks={tasks} />}
        </BentoTile>
    );
}

function Header({ overdue }: { overdue: number }) {
    return (
        // As every card on the home: the title on the first line, and the link on that line.
        <div className="flex items-start justify-between gap-2">
            <div className="flex min-w-0 items-center gap-2">
                <p className="text-[13px] font-semibold tracking-tight text-foreground">Tasks</p>
                {overdue > 0 && (
                    <span className="badge-soft shrink-0" data-tone="danger">
                        {overdue} overdue
                    </span>
                )}
            </div>
            <Button asChild size="sm" variant="ghost" className="-my-2 h-9 shrink-0 gap-1 text-xs">
                <a href="/portal/contractor/tasks">
                    All tasks <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function AllClear({ setupLeft }: { setupLeft: number }) {
    return (
        <>
            <div className="mt-2 flex items-center gap-2 rounded-md border border-success/20 bg-success/5 px-2.5 py-2 text-xs">
                <IconCircleCheck size={14} stroke={2} className="text-success" />
                <div>
                    <p className="font-medium text-foreground">All clear</p>
                    <p className="text-[11px] text-muted-foreground">No tasks due today.</p>
                </div>
            </div>
            <p className="mt-3 text-xs text-muted-foreground">A task you add shows here on the day it’s due.</p>
            {/* Right under the words, as the reviews block beside it has its button. */}
            <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                <Button asChild size="sm" variant="outline" className="h-9 text-xs">
                    <a href="/portal/contractor/tasks?new=1">Add a task</a>
                </Button>
                {setupLeft > 0 && (
                    <a
                        href="#quick-start"
                        className="inline-flex min-h-9 items-center gap-1 text-xs font-medium text-foreground hover:underline"
                    >
                        {setupLeft} setup {setupLeft === 1 ? 'step' : 'steps'} left
                        <IconChevronRight size={12} stroke={2} />
                    </a>
                )}
            </div>
        </>
    );
}

function TaskList({ tasks }: { tasks: CrmTaskLite[] }) {
    return (
        <ul className="mt-2 divide-y divide-border/60">
            {tasks.slice(0, 5).map((task) => (
                <TaskRow key={task.id} task={task} />
            ))}
        </ul>
    );
}

function TaskRow({ task }: { task: CrmTaskLite }): ReactElement {
    const [now] = useState(Date.now);
    const isOverdue = new Date(task.due_at).getTime() < now;
    const dotColor =
        task.priority === 'urgent' ? 'bg-destructive' : task.priority === 'high' ? 'bg-warning' : 'bg-info';
    return (
        <li className="flex items-center justify-between gap-3 py-2">
            <div className="flex min-w-0 items-center gap-2.5">
                <span className={cn('h-1.5 w-1.5 shrink-0 rounded-full', dotColor)} />
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-foreground">{task.title}</p>
                    <p
                        className={cn(
                            'text-[11px]',
                            isOverdue ? 'font-medium text-destructive' : 'text-muted-foreground',
                        )}
                    >
                        {isOverdue && <IconAlertTriangle size={10} stroke={2} className="mr-0.5 inline align-[-1px]" />}
                        {formatAppointmentTime(task.due_at, {
                            month: 'short',
                            day: 'numeric',
                            hour: 'numeric',
                            minute: '2-digit',
                        })}
                    </p>
                </div>
            </div>
        </li>
    );
}
