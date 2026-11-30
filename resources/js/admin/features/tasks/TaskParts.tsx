import type { ReactElement } from 'react';
import * as React from 'react';
import { Link, router } from '@inertiajs/react';
import { Building2, CheckCircle2, ChevronDown, ChevronRight, Clock, ExternalLink, Plus, User } from 'lucide-react';
import { Card } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Input } from '@/admin/ui/input';
import { formatDate, formatRelative } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { LANES, PRIORITY_CONFIG, byLane, type Lane, type TaskEntry } from './types';

function InlineAddTask({ lane, onAdd }: { lane: string; onAdd: (title: string, lane: string) => void }): ReactElement {
    const [active, setActive] = React.useState(false);
    const [value, setValue] = React.useState('');
    const inputRef = React.useRef<HTMLInputElement>(null);

    React.useEffect(() => {
        if (active && inputRef.current) inputRef.current.focus();
    }, [active]);

    const submit = (): void => {
        const trimmed = value.trim();
        if (!trimmed) {
            setActive(false);
            setValue('');
            return;
        }
        onAdd(trimmed, lane);
        setValue('');
        setActive(false);
    };

    if (!active) {
        return (
            <button
                type="button"
                onClick={() => {
                    setActive(true);
                }}
                className="flex w-full items-center gap-1.5 rounded-[var(--v2-radius-md)] px-2 py-1.5 text-xs text-[hsl(var(--v2-fg-subtle))] transition-colors hover:bg-[hsl(var(--v2-surface-2))] hover:text-[hsl(var(--v2-fg-muted))]"
            >
                <Plus className="size-3" />
                Add task
            </button>
        );
    }

    return (
        <div className="px-1">
            <Input
                ref={inputRef}
                value={value}
                onChange={(e) => {
                    setValue(e.target.value);
                }}
                onKeyDown={(e) => {
                    if (e.key === 'Enter') submit();
                    if (e.key === 'Escape') {
                        setActive(false);
                        setValue('');
                    }
                }}
                onBlur={submit}
                placeholder="Task title, then Enter…"
                className="h-8 text-xs"
            />
        </div>
    );
}

function TaskCard({ task }: { task: TaskEntry }): ReactElement {
    const pri = PRIORITY_CONFIG[task.priority];
    const assigneeName = task.assignee?.name ?? 'Unassigned';

    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-3 shadow-[var(--v2-shadow-xs)] transition-shadow hover:shadow-[var(--v2-shadow-sm)]">
            <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1">
                    <p className="truncate text-sm font-medium text-[hsl(var(--v2-fg))]">{task.title}</p>
                    <p className="mt-0.5 flex items-center gap-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                        <User className="size-2.5" /> {assigneeName}
                    </p>
                </div>
                <Badge tone={pri.tone}>{pri.label}</Badge>
            </div>
            <div className="mt-2 flex items-center justify-between">
                <span className="flex items-center gap-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                    <Clock className="size-2.5" />
                    {formatDate(task.due_date, 'MMM d')}
                </span>
                {task.company ? (
                    <span className="flex items-center gap-1 text-[10px] text-[hsl(var(--v2-fg-muted))]">
                        <Building2 className="size-2.5" /> {task.company.name}
                    </span>
                ) : null}
            </div>
            {task.related ? (
                <Link
                    href={task.related.url}
                    className="mt-1.5 flex items-center gap-1 text-[10px] text-[hsl(var(--v2-fg))] hover:underline"
                >
                    <ExternalLink className="size-2.5" />
                    {task.related.type}: {task.related.label}
                </Link>
            ) : null}
        </div>
    );
}

function CompletedTaskRow({ task }: { task: TaskEntry }): ReactElement {
    const pri = PRIORITY_CONFIG[task.priority];

    return (
        <li className="flex items-center gap-3 py-2 text-sm">
            <CheckCircle2 className="size-4 shrink-0 text-[hsl(var(--v2-success-fg))]" />
            <span className="min-w-0 flex-1 truncate text-[hsl(var(--v2-fg-muted))] line-through">{task.title}</span>
            {task.assignee ? (
                <span className="hidden text-xs text-[hsl(var(--v2-fg-subtle))] md:inline">{task.assignee.name}</span>
            ) : null}
            <Badge tone={pri.tone}>{pri.label}</Badge>
            <span className="w-28 text-right text-xs text-[hsl(var(--v2-fg-subtle))]">
                {task.completed_at ? formatRelative(task.completed_at) : '—'}
            </span>
        </li>
    );
}

const addTask = (title: string, lane: string): void => {
    router.post('/dashboard/v2/tasks', { title, lane }, { preserveScroll: true });
};

function LaneColumn({ lane, laneTasks }: { lane: Lane; laneTasks: TaskEntry[] }): ReactElement {
    return (
        <div
            className={cn(
                'flex flex-col rounded-[var(--v2-radius-lg)] border border-t-[3px] bg-[hsl(var(--v2-surface-1))]',
                lane.borderClass,
            )}
        >
            <div className="flex items-center justify-between px-3 py-2.5">
                <div className="flex items-center gap-2">
                    <span className={cn('inline-block size-2 rounded-full', lane.dotClass)} aria-hidden />
                    <span className="text-xs font-semibold text-[hsl(var(--v2-fg))]">{lane.label}</span>
                    <Badge tone={lane.key === 'overdue' ? 'destructive' : lane.key === 'today' ? 'warning' : 'info'}>
                        {laneTasks.length}
                    </Badge>
                </div>
            </div>

            {/* Inline add */}
            <div className="px-2">
                <InlineAddTask lane={lane.key} onAdd={addTask} />
            </div>

            <div className="max-h-[520px] space-y-2 overflow-y-auto px-2 pt-1 pb-3">
                {laneTasks.length === 0 ? (
                    <p className="py-6 text-center text-xs text-[hsl(var(--v2-fg-subtle))]">No tasks</p>
                ) : (
                    laneTasks.map((task) => <TaskCard key={task.id} task={task} />)
                )}
            </div>
        </div>
    );
}

/** The three lanes; a task lands in one by its due date. */
export function Board({ tasks }: { tasks: TaskEntry[] }): ReactElement {
    const lanes = React.useMemo(() => byLane(tasks), [tasks]);
    return (
        <div className="-mx-1 mt-4 overflow-x-auto">
            <div className="grid min-w-[840px] grid-cols-3 gap-3 px-1 pb-4 md:min-w-0">
                {LANES.map((lane) => (
                    <LaneColumn key={lane.key} lane={lane} laneTasks={lanes[lane.key]} />
                ))}
            </div>
        </div>
    );
}

export function CompletedTasks({ tasks }: { tasks: TaskEntry[] }): ReactElement {
    const [completedOpen, setCompletedOpen] = React.useState(false);
    return (
        <Card className="mt-6">
            <button
                type="button"
                onClick={() => {
                    setCompletedOpen((o) => !o);
                }}
                className="flex w-full items-center gap-2 px-5 py-3.5 text-left"
            >
                {completedOpen ? (
                    <ChevronDown className="size-4 text-[hsl(var(--v2-fg-muted))]" />
                ) : (
                    <ChevronRight className="size-4 text-[hsl(var(--v2-fg-muted))]" />
                )}
                <span className="text-sm font-semibold text-[hsl(var(--v2-fg))]">Completed tasks</span>
                <Badge tone="success">{tasks.length}</Badge>
            </button>
            {completedOpen ? (
                <div className="border-t border-[hsl(var(--v2-border))] px-5 pt-2 pb-4">
                    <ul className="divide-y divide-[hsl(var(--v2-border))]">
                        {tasks.map((task) => (
                            <CompletedTaskRow key={task.id} task={task} />
                        ))}
                    </ul>
                </div>
            ) : null}
        </Card>
    );
}
