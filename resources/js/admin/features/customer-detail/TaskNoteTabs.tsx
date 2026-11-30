import type { ReactElement } from 'react';
import { AlertTriangle, CheckCircle2, Clock, ListTodo, StickyNote } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { EmptyState } from '@/admin/patterns/empty-state';
import { formatRelative } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { PRIORITY_TONE, type NoteEntry, type TaskEntry } from './types';

function TaskIcon({ task }: { task: TaskEntry }): ReactElement {
    if (task.is_completed) return <CheckCircle2 className="size-4 shrink-0 text-[hsl(var(--v2-success-fg))]" />;
    if (task.is_overdue) return <AlertTriangle className="size-4 shrink-0 text-[hsl(var(--v2-destructive-fg))]" />;
    return <Clock className="size-4 shrink-0 text-[hsl(var(--v2-fg-muted))]" />;
}

function TaskRow({ task }: { task: TaskEntry }): ReactElement {
    return (
        <li className="flex items-center gap-3 py-2.5">
            <TaskIcon task={task} />
            <span
                className={cn(
                    'min-w-0 flex-1 truncate',
                    task.is_completed && 'text-[hsl(var(--v2-fg-muted))] line-through',
                )}
            >
                {task.title}
            </span>
            {task.priority_label ? (
                <Badge tone={PRIORITY_TONE[task.priority ?? ''] ?? 'neutral'}>{task.priority_label}</Badge>
            ) : null}
            {task.assignee ? (
                <span className="text-xs text-[hsl(var(--v2-fg-muted))]">{task.assignee.name}</span>
            ) : null}
            {task.due_at ? (
                <span
                    className={cn(
                        'text-xs tabular-nums',
                        task.is_overdue ? 'text-[hsl(var(--v2-destructive-fg))]' : 'text-[hsl(var(--v2-fg-muted))]',
                    )}
                >
                    {formatRelative(task.due_at)}
                </span>
            ) : null}
        </li>
    );
}

export function TasksTab({ tasks }: { tasks: TaskEntry[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Tasks ({tasks.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {tasks.length === 0 ? (
                    <EmptyState icon={ListTodo} title="No tasks" description="Tasks for this customer appear here." />
                ) : (
                    <ul className="divide-y divide-[hsl(var(--v2-border))] text-sm">
                        {tasks.map((task) => (
                            <TaskRow key={task.id} task={task} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function NotesTab({ notes }: { notes: NoteEntry[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Notes ({notes.length})</CardTitle>
            </CardHeader>
            <CardContent>
                {notes.length === 0 ? (
                    <EmptyState icon={StickyNote} title="No notes" description="Notes for this customer appear here." />
                ) : (
                    <ul className="space-y-3">
                        {notes.map((note) => (
                            <li
                                key={note.id}
                                className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3"
                            >
                                <p className="text-sm whitespace-pre-wrap text-[hsl(var(--v2-fg))]">{note.body}</p>
                                <p className="mt-1.5 text-xs text-[hsl(var(--v2-fg-muted))]">
                                    {formatRelative(note.created_at)}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
