import type { ReactElement } from 'react';
import { Calendar as CalendarIcon, Clock, Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { format12Hour } from '@/lib/formatters';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';
import {
    DAYS_FULL,
    MONTH_NAMES,
    isSameDay,
    jobTime,
    toDateKey,
    type Job,
    type MarkedDay,
    type KeyedSlot,
} from './calendarData';

function DayJobs({ selectedJobs }: { selectedJobs: Job[] }): ReactElement {
    if (selectedJobs.length === 0) {
        return (
            <div className="rounded-lg border border-dashed border-border bg-muted/20 px-3 py-6 text-center">
                <CalendarIcon className="mx-auto mb-2 h-5 w-5 text-muted-foreground" aria-hidden />
                <p className="text-sm text-muted-foreground">No jobs on this day.</p>
            </div>
        );
    }
    return (
        <ul className="space-y-2">
            {selectedJobs.map((job) => (
                <li key={job.id}>
                    <a
                        href={`/portal/contractor/projects/${String(job.id)}`}
                        className="flex items-start justify-between gap-3 rounded-lg border border-border bg-muted/30 px-3 py-2 transition-colors hover:bg-muted"
                    >
                        <span className="min-w-0">
                            <span className="block text-sm font-medium text-foreground tabular-nums">
                                {job.scheduled_at ? jobTime(job.scheduled_at) : 'Not scheduled yet'}
                            </span>
                            <span className="block truncate text-sm text-foreground">{job.title ?? 'Job'}</span>
                            {job.customer ? (
                                <span className="block truncate text-xs text-muted-foreground">{job.customer}</span>
                            ) : null}
                            {job.texts_off ? (
                                <span className="mt-1 block">
                                    <TextsOffBadge />
                                </span>
                            ) : null}
                        </span>
                        {job.past_due ? (
                            <StatusBadge status="past_due" label="To close" size="sm" />
                        ) : (
                            <StatusBadge status={job.status} size="sm" />
                        )}
                    </a>
                </li>
            ))}
        </ul>
    );
}

/** A day off with a job on it says so: "Day off" alone read as if nothing was booked. */
function dayLabel(workDay: boolean, jobs: number): string {
    if (workDay) return 'Work day';
    return jobs > 0 ? `Day off · ${String(jobs)} ${jobs === 1 ? 'job' : 'jobs'}` : 'Day off';
}

interface PanelProps {
    selectedDate: Date;
    today: Date;
    workDay: boolean;
    jobs: Job[];
    marked: MarkedDay[];
}

export function DayPanel({ selectedDate, today, workDay, jobs, marked }: PanelProps): ReactElement {
    return (
        <Card className="shadow-sm">
            <CardHeader className="pb-3">
                <CardDescription className="text-xs tracking-wider uppercase">
                    {isSameDay(selectedDate, today) ? 'Today' : 'Selected'}
                </CardDescription>
                <CardTitle className="text-lg font-semibold">{DAYS_FULL[selectedDate.getDay()]}</CardTitle>
                <p className="text-sm text-muted-foreground">
                    {/* The year only when it isn't this one, as every date in the portal. */}
                    {MONTH_NAMES[selectedDate.getMonth()]} {selectedDate.getDate()}
                    {selectedDate.getFullYear() !== today.getFullYear()
                        ? `, ${String(selectedDate.getFullYear())}`
                        : ''}
                </p>
            </CardHeader>
            <CardContent className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                    <StatusBadge
                        status={workDay ? 'active' : 'closed'}
                        label={dayLabel(workDay, jobs.length)}
                        size="sm"
                    />
                    <Button asChild size="sm" variant="soft" className="h-9 gap-1.5">
                        <a href={`/portal/contractor/quick-schedule?date=${toDateKey(selectedDate)}`}>
                            <Plus className="h-3.5 w-3.5" />
                            Schedule
                        </a>
                    </Button>
                </div>
                <DayJobs selectedJobs={jobs} />
                {marked.map((ev) => (
                    <p key={ev.id} className="text-xs text-muted-foreground">
                        {ev.isActive ? 'You marked this day as available.' : 'You marked this day as unavailable.'}
                    </p>
                ))}
            </CardContent>
        </Card>
    );
}

export function HoursCard({ slots }: { slots: KeyedSlot[] }): ReactElement {
    return (
        <Card className="shadow-sm">
            <CardHeader className="pb-3">
                <CardTitle className="text-base font-semibold">Working hours</CardTitle>
                <CardDescription>Your weekly availability</CardDescription>
            </CardHeader>
            <CardContent>
                {slots.length > 0 ? (
                    <ul className="space-y-2">
                        {slots.map((s) => (
                            <li
                                key={s.key}
                                className="flex items-center gap-2 rounded-lg border border-border bg-muted/30 px-3 py-2"
                            >
                                <Clock className="h-4 w-4 flex-shrink-0 text-foreground" />
                                <span className="text-sm font-medium text-foreground">
                                    {format12Hour(s.start)} to {format12Hour(s.end)}
                                </span>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-xs text-muted-foreground">No working hours set yet</p>
                )}
            </CardContent>
        </Card>
    );
}
