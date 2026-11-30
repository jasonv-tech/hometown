import type { ReactElement } from 'react';
import React from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconChevronRight } from '@/components/icons';
import { cn } from '@/lib/utils';
import { businessDay } from '../utils';
import type { AppointmentLite } from '../types';

interface DayInfo {
    weekday: string;
    date: number;
    key: string;
    count: number;
    isToday: boolean;
    /** Working hours that day, by the rule Homie books by. */
    working: boolean;
}

/** The server's word on the next five days: which have working hours, and whether the pro set their own. */
export interface WeekAhead {
    days: { date: string; working: boolean }[];
    hours_set: boolean;
}

const FIVE_DAYS = [0, 1, 2, 3, 4];

const jobs = (count: number): string => `${String(count)} ${count === 1 ? 'job' : 'jobs'}`;

/** The next five days where the business is, each with how many jobs it holds; today's from the server when given. */
function nextFiveDays(items: AppointmentLite[], weekAhead: WeekAhead | null, todayCount?: number): DayInfo[] {
    const [y = 1970, m = 1, d = 1] = businessDay(new Date()).split('-').map(Number);
    return FIVE_DAYS.map((i) => {
        // Noon UTC keeps the arithmetic clear of daylight-saving edges.
        const day = new Date(Date.UTC(y, m - 1, d + i, 12));
        const key = day.toISOString().slice(0, 10);
        return {
            weekday: day.toLocaleDateString('en-US', { weekday: 'short', timeZone: 'UTC' }),
            date: day.getUTCDate(),
            key,
            count:
                i === 0 && todayCount !== undefined
                    ? todayCount
                    : items.filter((a) => a.scheduled_at && businessDay(a.scheduled_at) === key).length,
            isToday: i === 0,
            working: weekAhead?.days.find((w) => w.date === key)?.working ?? true,
        };
    });
}

function DayCell({ day }: { day: DayInfo }): ReactElement {
    const name = day.isToday ? 'Today' : day.weekday;
    let note = 'Day off';
    if (day.count > 0) note = jobs(day.count);
    else if (day.working) note = 'Open';
    return (
        <li>
            <a
                href={`/portal/contractor/calendar?date=${day.key}`}
                aria-label={`${name}, ${day.count > 0 || day.working ? jobs(day.count) : 'day off'}`}
                className={cn(
                    'flex flex-col items-center gap-0.5 rounded-md border py-2 text-center transition-colors hover:border-foreground/25 hover:bg-portal-accent-soft/30',
                    day.isToday ? 'border-foreground/25 bg-portal-accent-soft/40' : 'border-border bg-card/50',
                )}
            >
                <span className="text-[11px] font-medium text-muted-foreground">{name}</span>
                <span className="num-tabular font-display text-base font-semibold tracking-tight text-foreground">
                    {day.date}
                </span>
                <span
                    className={cn(
                        'num-tabular text-[11px]',
                        day.count > 0 ? 'font-medium text-foreground' : 'text-muted-foreground',
                    )}
                >
                    {note}
                </span>
            </a>
        </li>
    );
}

export function CalendarPeekBlock({
    items,
    weekAhead = null,
    todayCount,
}: {
    items: AppointmentLite[];
    weekAhead?: WeekAhead | null | undefined;
    todayCount?: number | undefined;
}): ReactElement {
    // Today's count from the server: the items are the jobs still to come, and the open ones from earlier today are to close.
    const days = React.useMemo(() => nextFiveDays(items, weekAhead, todayCount), [items, weekAhead, todayCount]);
    const total = days.reduce((sum, day) => sum + day.count, 0);

    return (
        <BentoTile col={{ base: 12, xl: 3 }}>
            <div className="flex items-start justify-between gap-2">
                <div>
                    <p className="text-[13px] font-semibold tracking-tight text-foreground">Next 5 days</p>
                    {/* Today's done and to close count too, so not "booked": Jobs ahead beside it counts only what is to come. */}
                    <p className="text-xs text-muted-foreground">
                        {total === 0 ? 'Nothing booked yet' : `${jobs(total)} on the calendar`}
                    </p>
                </div>
                <Button asChild size="sm" variant="ghost" className="-my-2 h-9 gap-1 text-xs">
                    <a href="/portal/contractor/calendar">
                        Calendar <IconChevronRight size={12} stroke={2} />
                    </a>
                </Button>
            </div>
            <ol className="mt-3 grid grid-cols-5 gap-1.5">
                {days.map((day) => (
                    <DayCell key={day.key} day={day} />
                ))}
            </ol>
            <Button asChild size="sm" variant="outline" className="mt-3 h-9 w-full text-xs">
                <a href="/portal/contractor/calendar?availability=1">
                    {weekAhead?.hours_set ? 'Change your working hours' : 'Set your working hours'}
                </a>
            </Button>
        </BentoTile>
    );
}
