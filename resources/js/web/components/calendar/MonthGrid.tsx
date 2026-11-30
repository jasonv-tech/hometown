import type { ReactElement } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import {
    DAY_OFF,
    DAYS,
    DAYS_FULL,
    DAYS_SHORT,
    MONTH_NAMES,
    isSameDay,
    jobTime,
    monthCells,
    toDateKey,
    type Job,
    type MarkedDay,
} from './calendarData';

/** The day's jobs: a dot on phones; on wider screens the first two by time, as a time and a dot each. */
function JobChips({ cellJobs }: { cellJobs: Job[] }): ReactElement {
    return (
        <>
            <span className="mt-auto flex items-center gap-0.5 pt-1 sm:hidden" aria-hidden>
                <span
                    className={cn(
                        'h-1.5 w-1.5 rounded-full',
                        cellJobs.some((job) => job.past_due) ? 'bg-warning' : 'bg-primary',
                    )}
                />
            </span>
            <span className="mt-1 hidden w-full space-y-0.5 sm:block">
                {cellJobs.slice(0, 2).map((job) => (
                    <span
                        key={job.id}
                        title={`${job.scheduled_at ? `${jobTime(job.scheduled_at)} ` : ''}${job.customer ?? job.title ?? 'Job'}`}
                        className={cn(
                            'flex items-center gap-1 truncate rounded px-1 py-0.5 text-[11px] leading-tight tabular-nums',
                            job.past_due ? 'bg-muted text-warning-ink' : 'bg-muted text-foreground',
                        )}
                    >
                        <span
                            className={cn(
                                'h-1.5 w-1.5 shrink-0 rounded-full',
                                job.past_due ? 'bg-warning' : 'bg-primary',
                            )}
                            aria-hidden
                        />
                        {job.scheduled_at ? jobTime(job.scheduled_at) : 'Job'}
                    </span>
                ))}
                {cellJobs.length > 2 ? (
                    <span className="block px-1 text-[11px] text-muted-foreground">+{cellJobs.length - 2} more</span>
                ) : null}
            </span>
        </>
    );
}

/** A day marked by hand, open or closed, as one dot. */
function MarkedDot({ day }: { day: MarkedDay }): ReactElement {
    return (
        <span className="mt-auto flex items-center gap-0.5 pt-1" aria-hidden>
            <span className={cn('h-1.5 w-1.5 rounded-full', day.isActive ? 'bg-success' : 'bg-muted-foreground/40')} />
        </span>
    );
}

interface CellProps {
    date: Date;
    viewDate: Date;
    today: Date;
    selectedDate: Date;
    workDays: number[];
    cellJobs: Job[];
    marked: MarkedDay | undefined;
    onSelect: (date: Date) => void;
}

function cellLabel(date: Date, jobs: number): string {
    const day = `${String(DAYS_FULL[date.getDay()])}, ${String(MONTH_NAMES[date.getMonth()])} ${String(date.getDate())}`;
    return jobs ? `${day}, ${String(jobs)} ${jobs === 1 ? 'job' : 'jobs'}` : day;
}

function cellLook(isSelected: boolean, isToday: boolean): string {
    if (isSelected) return 'border-primary bg-muted ring-2 ring-ring/30';
    return isToday ? 'border-foreground/25 bg-muted' : 'border-border bg-card';
}

function numberLook(isToday: boolean, isSelected: boolean, isCurrentMonth: boolean): string {
    if (isToday) return 'rounded-full bg-primary text-primary-foreground shadow-sm';
    if (isSelected || isCurrentMonth) return 'text-foreground';
    return 'text-muted-foreground';
}

function DayCell({
    date,
    viewDate,
    today,
    selectedDate,
    workDays,
    cellJobs,
    marked,
    onSelect,
}: CellProps): ReactElement {
    const isCurrentMonth = date.getMonth() === viewDate.getMonth();
    const isToday = isSameDay(date, today);
    const isSelected = isSameDay(date, selectedDate);
    const isWorkDay = workDays.includes(date.getDay());
    const quiet = !isSelected && !isToday;
    return (
        <button
            type="button"
            onClick={() => {
                onSelect(date);
            }}
            className={cn(
                'group relative flex min-h-[52px] min-w-0 flex-col items-center justify-start rounded-lg border p-1.5 text-left transition-all sm:min-h-[88px] sm:items-stretch sm:p-2',
                'hover:border-foreground/25 hover:bg-muted/50 hover:shadow-sm',
                cellLook(isSelected, isToday),
                // Another month's day is quieter by its number and background only: its jobs are real jobs, this
                // week's among them, and read at full strength.
                !isCurrentMonth && quiet && 'bg-muted/40',
                isCurrentMonth && !isWorkDay && !isSelected && DAY_OFF,
            )}
            aria-label={cellLabel(date, cellJobs.length)}
            aria-pressed={isSelected}
        >
            <span
                className={cn(
                    'flex h-6 w-6 items-center justify-center text-xs font-semibold sm:h-7 sm:w-7 sm:text-sm',
                    numberLook(isToday, isSelected, isCurrentMonth),
                )}
            >
                {date.getDate()}
            </span>
            {cellJobs.length > 0 ? <JobChips cellJobs={cellJobs} /> : null}
            {cellJobs.length === 0 && marked ? <MarkedDot day={marked} /> : null}
        </button>
    );
}

function Legend(): ReactElement {
    return (
        <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border pt-4 text-xs text-muted-foreground">
            <div className="flex items-center gap-1.5">
                <span className="h-2 w-2 rounded-full bg-primary" aria-hidden />
                Job
            </div>
            <div className="flex items-center gap-1.5">
                <span className="h-2 w-2 rounded-full bg-warning" aria-hidden />
                To close
            </div>
            <div className="flex items-center gap-1.5">
                {/* 16 px, so the lines read as a pattern and not as one slash. */}
                <span className={cn('h-4 w-4 rounded-sm border border-border', DAY_OFF)} aria-hidden />
                Day off
            </div>
        </div>
    );
}

interface GridProps {
    viewDate: Date;
    today: Date;
    selectedDate: Date;
    workDays: number[];
    jobsByDate: Map<string, Job[]>;
    markedByDate: Map<string, MarkedDay[]>;
    onSelect: (date: Date) => void;
    onToday: () => void;
    onMonth: (step: -1 | 1) => void;
}

export function MonthGrid(props: GridProps): ReactElement {
    const { viewDate, jobsByDate, markedByDate } = props;
    const goToToday = props.onToday;
    const goToPrevMonth = (): void => {
        props.onMonth(-1);
    };
    const goToNextMonth = (): void => {
        props.onMonth(1);
    };
    return (
        <Card className="shadow-sm lg:col-span-2">
            <CardHeader className="pb-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-2">
                        <h3 className="text-lg font-semibold text-foreground sm:text-xl">
                            {MONTH_NAMES[viewDate.getMonth()]} {viewDate.getFullYear()}
                        </h3>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button variant="outline" size="sm" onClick={goToToday} className="h-9 text-xs">
                            Today
                        </Button>
                        <div className="flex items-center gap-1 rounded-lg border border-border bg-card p-0.5">
                            <button
                                type="button"
                                onClick={goToPrevMonth}
                                aria-label="Previous month"
                                className="flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            >
                                <ChevronLeft className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={goToNextMonth}
                                aria-label="Next month"
                                className="flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            >
                                <ChevronRight className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </CardHeader>
            <CardContent className="p-3 sm:p-6 sm:pt-0">
                {/* Weekday header */}
                <div className="mb-2 grid grid-cols-7 gap-1 sm:gap-2">
                    {DAYS.map((d, i) => (
                        <div
                            key={d}
                            className="flex h-8 items-center justify-center text-[11px] font-semibold tracking-wider text-muted-foreground uppercase sm:text-xs"
                        >
                            <span className="hidden sm:inline">{d}</span>
                            <span className="sm:hidden">{DAYS_SHORT[i]}</span>
                        </div>
                    ))}
                </div>
                <div className="grid grid-cols-7 gap-1 sm:gap-2">
                    {monthCells(viewDate).map((date) => (
                        <DayCell
                            key={toDateKey(date)}
                            date={date}
                            viewDate={viewDate}
                            today={props.today}
                            selectedDate={props.selectedDate}
                            workDays={props.workDays}
                            cellJobs={jobsByDate.get(toDateKey(date)) ?? []}
                            marked={markedByDate.get(toDateKey(date))?.[0]}
                            onSelect={props.onSelect}
                        />
                    ))}
                </div>
                <Legend />
            </CardContent>
        </Card>
    );
}
