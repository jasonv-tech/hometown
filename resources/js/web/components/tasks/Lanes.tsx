import type { ReactElement } from 'react';
import { useState } from 'react';
import { CheckCircle2, ChevronDown, ChevronUp } from 'lucide-react';
import { motion } from 'framer-motion';
import { Badge } from '@/components/ui/badge';
import { listItem, listStagger } from '@/lib/motion';
import type { CrmTask } from '@/types/crm';
import type { SnoozeOption } from './taskData';
import { TaskCard } from './TaskCard';

interface LaneProps {
    title: string;
    count: number;
    badgeClassName?: string | undefined;
    accentBorder: string;
    tasks: CrmTask[];
    onComplete: (id: number) => void;
    onSnooze: (id: number, option: SnoozeOption) => void;
}

export function Lane({
    title,
    count,
    badgeClassName,
    accentBorder,
    tasks,
    onComplete,
    onSnooze,
}: LaneProps): ReactElement {
    return (
        <div className="flex flex-col">
            {/* Lane header */}
            <div
                className={`mb-3 flex items-center justify-between rounded-lg border-l-4 bg-card px-4 py-2.5 ${accentBorder}`}
            >
                <h3 className="text-sm font-semibold text-foreground">{title}</h3>
                <Badge variant="secondary" className={badgeClassName}>
                    {count}
                </Badge>
            </div>

            {/* Cards */}
            <motion.div className="flex flex-col gap-3" variants={listStagger} initial="hidden" animate="visible">
                {tasks.length === 0 ? (
                    <p className="py-8 text-center text-sm text-muted-foreground">No tasks in this lane</p>
                ) : (
                    tasks.map((task) => (
                        <motion.div key={task.id} variants={listItem}>
                            <TaskCard task={task} onComplete={onComplete} onSnooze={onSnooze} />
                        </motion.div>
                    ))
                )}
            </motion.div>
        </div>
    );
}

/** The finished tasks, folded until asked for. */
export function CompletedSection({
    completed,
    onComplete,
    onSnooze,
}: {
    completed: CrmTask[];
    onComplete: (id: number) => void;
    onSnooze: (id: number, option: SnoozeOption) => void;
}): ReactElement {
    const [showCompleted, setShowCompleted] = useState(false);
    return (
        <div className="mt-8">
            <button
                type="button"
                onClick={() => {
                    setShowCompleted((prev) => !prev);
                }}
                className="flex w-full items-center justify-between rounded-lg border bg-card px-4 py-3 text-left transition-colors hover:bg-muted/40"
            >
                <div className="flex items-center gap-2">
                    <CheckCircle2 className="h-4 w-4 text-success-ink" />
                    <span className="text-sm font-semibold text-foreground">Completed</span>
                    <Badge variant="secondary" className="text-xs">
                        {completed.length}
                    </Badge>
                </div>
                {showCompleted ? (
                    <ChevronUp className="h-4 w-4 text-muted-foreground" />
                ) : (
                    <ChevronDown className="h-4 w-4 text-muted-foreground" />
                )}
            </button>

            {showCompleted ? (
                <motion.div
                    className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    variants={listStagger}
                    initial="hidden"
                    animate="visible"
                >
                    {completed.length === 0 ? (
                        <p className="col-span-full py-8 text-center text-sm text-muted-foreground">
                            No completed tasks yet. Tasks you finish will show up here.
                        </p>
                    ) : (
                        completed.map((task) => (
                            <motion.div key={task.id} variants={listItem}>
                                <TaskCard task={task} onComplete={onComplete} onSnooze={onSnooze} isCompleted />
                            </motion.div>
                        ))
                    )}
                </motion.div>
            ) : null}
        </div>
    );
}
