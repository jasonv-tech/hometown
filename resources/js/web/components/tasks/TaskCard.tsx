import type { ElementType, ReactElement } from 'react';
import { CheckCircle2, Clock, Mail, MapPin, MessageSquare, Phone } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatDate as businessDate, formatDateTime as businessDateTime } from '@/lib/formatters';
import type { CrmTask } from '@/types/crm';
import type { SnoozeOption } from './taskData';

const formatDate = (iso?: string | null): string => (iso ? businessDate(iso) : '—');

const formatDateTime = (iso?: string | null): string => (iso ? businessDateTime(iso) : '—');

const channelIcons: Record<string, ElementType | null | undefined> = {
    call: Phone,
    sms: MessageSquare,
    email: Mail,
    visit: MapPin,
    none: null,
};

// The words for a priority when the server sends none, so the pill is never an empty bar.
const PRIORITY_WORDS: Record<string, string> = { low: 'Low', normal: 'Normal', high: 'High', urgent: 'Urgent' };

const NORMAL_TONE = 'border-info/30 bg-info/10 text-info-ink';

const priorityTone: Record<string, string | undefined> = {
    low: 'border-border bg-muted/60 text-muted-foreground',
    normal: 'border-info/30 bg-info/10 text-info-ink',
    high: 'border-border bg-muted text-warning-ink',
    urgent: 'border-destructive/30 bg-destructive/10 text-danger-ink',
};

function TaskBadges({ task, isCompleted }: { task: CrmTask; isCompleted: boolean }): ReactElement {
    return (
        <div className="flex flex-wrap items-center gap-2">
            <span
                className={`inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-medium ${priorityTone[task.priority] ?? NORMAL_TONE}`}
            >
                {task.priority_label ?? PRIORITY_WORDS[task.priority] ?? 'Normal'}
            </span>

            {task.due_at ? (
                <span
                    className={`flex items-center gap-1 text-xs ${
                        task.is_overdue && !isCompleted ? 'font-medium text-danger-ink' : 'text-muted-foreground'
                    }`}
                >
                    <Clock className="h-3 w-3" />
                    {formatDateTime(task.due_at)}
                </span>
            ) : null}

            {isCompleted && task.completed_at ? (
                <span className="flex items-center gap-1 text-xs text-success-ink">
                    <CheckCircle2 className="h-3 w-3" />
                    {formatDate(task.completed_at)}
                </span>
            ) : null}
        </div>
    );
}

function TaskActions({
    id,
    onComplete,
    onSnooze,
}: {
    id: number;
    onComplete: (id: number) => void;
    onSnooze: (id: number, option: SnoozeOption) => void;
}): ReactElement {
    return (
        <div className="flex items-center gap-2 pt-1">
            <Button
                variant="outline"
                size="sm"
                className="h-7 text-xs"
                onClick={() => {
                    onComplete(id);
                }}
            >
                <CheckCircle2 className="h-3.5 w-3.5" />
                Complete
            </Button>

            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="sm" className="h-7 text-xs text-muted-foreground">
                        <Clock className="h-3.5 w-3.5" />
                        Snooze
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start">
                    <DropdownMenuItem
                        onClick={() => {
                            onSnooze(id, 'hour');
                        }}
                    >
                        1 hour
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onClick={() => {
                            onSnooze(id, 'tomorrow');
                        }}
                    >
                        Tomorrow
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onClick={() => {
                            onSnooze(id, 'next_week');
                        }}
                    >
                        Next week
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

export function TaskCard({
    task,
    onComplete,
    onSnooze,
    isCompleted = false,
}: {
    task: CrmTask;
    onComplete: (id: number) => void;
    onSnooze: (id: number, option: SnoozeOption) => void;
    isCompleted?: boolean;
}): ReactElement {
    const ChannelIcon = channelIcons[task.channel_hint] ?? null;

    return (
        <Card className="group transition-shadow hover:shadow-md">
            <CardContent className="space-y-2.5 p-4">
                {/* Title row */}
                <div className="flex items-start justify-between gap-2">
                    <h4
                        className={`text-sm leading-snug font-semibold ${
                            isCompleted ? 'text-muted-foreground line-through' : 'text-foreground'
                        }`}
                    >
                        {task.title}
                    </h4>
                    {ChannelIcon ? <ChannelIcon className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" /> : null}
                </div>

                {/* Description */}
                {task.description ? (
                    <p className="line-clamp-2 text-sm text-muted-foreground">{task.description}</p>
                ) : null}

                <TaskBadges task={task} isCompleted={isCompleted} />

                {isCompleted ? null : <TaskActions id={task.id} onComplete={onComplete} onSnooze={onSnooze} />}
            </CardContent>
        </Card>
    );
}
