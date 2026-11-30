import type { ReactElement } from 'react';
import { Clock } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { EmptyState } from '@/admin/patterns/empty-state';
import { formatRelative } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { KIND_COLORS, type TimelineEntry } from './types';

function TimelineItem({ entry }: { entry: TimelineEntry }): ReactElement {
    return (
        <li className="relative flex gap-3 pl-5">
            {/* Dot */}
            <div
                className={cn(
                    'absolute top-1 left-0 size-3.5 rounded-full border-2 border-[hsl(var(--v2-surface-0))]',
                    KIND_COLORS[entry.kind] ?? 'bg-[hsl(var(--v2-fg-muted))]',
                )}
            />
            <div className="min-w-0 flex-1">
                <p className="text-xs font-medium text-[hsl(var(--v2-fg))]">{entry.summary}</p>
                <div className="mt-0.5 flex items-center gap-2 text-[10px] text-[hsl(var(--v2-fg-muted))]">
                    {entry.actor ? <span>{entry.actor.name}</span> : null}
                    {entry.occurred_at ? <span>{formatRelative(entry.occurred_at)}</span> : null}
                </div>
            </div>
        </li>
    );
}

export function ActivityCard({ timeline }: { timeline: TimelineEntry[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Activity</CardTitle>
                <CardDescription>
                    {timeline.length} event{timeline.length !== 1 ? 's' : ''}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {timeline.length === 0 ? (
                    <EmptyState
                        icon={Clock}
                        title="No activity"
                        description="Quotes, payments, notes and tasks the pros record for this customer show here."
                    />
                ) : (
                    <div className="relative max-h-[600px] overflow-y-auto pr-1">
                        {/* Timeline line */}
                        <div className="absolute top-0 bottom-0 left-[7px] w-px bg-[hsl(var(--v2-border))]" />

                        <ul className="space-y-4">
                            {timeline.map((entry) => (
                                <TimelineItem key={entry.id} entry={entry} />
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
