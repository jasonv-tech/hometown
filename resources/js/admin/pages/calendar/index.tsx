import type { ReactElement } from 'react';
import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CalendarCheck, ChevronLeft, ChevronRight } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { formatDateTZ, formatDate } from '@/admin/lib/formatters';
import { appointmentStatus } from '@/admin/lib/appointment-status';

interface Event {
    id: number;
    title: string;
    start: string | null;
    end: string | null;
    customer: string | null;
    contractor: string | null;
    status: string | number;
}

interface Props {
    events: Event[];
    range: { start: string; end: string };
}

// Days are the business's days (Central Time), like the times beside them.
const DAY = 'EEEE, MMMM d';

/** A calendar day a week before or after, counted on the date itself, with no clock or zone in the way. */
function shiftRange(start: string, direction: number): string {
    const [y = 1970, m = 1, d = 1] = start.split('-').map(Number);
    const moved = new Date(Date.UTC(y, m - 1, d + direction * 7));
    return moved.toISOString().slice(0, 10);
}

function goTo(start: string): void {
    router.get('/dashboard/v2/calendar', { start }, { preserveState: true, preserveScroll: true, replace: true });
}

function WeekNav({ range, now }: { range: Props['range']; now: Date }): ReactElement {
    return (
        <div className="flex items-center gap-2">
            <Button
                variant="outline"
                aria-label="Previous week"
                onClick={() => {
                    goTo(shiftRange(range.start, -1));
                }}
            >
                <ChevronLeft className="size-4" />
            </Button>
            <Button
                variant="outline"
                onClick={() => {
                    // Today where the business is: at 8 PM in Mississippi it is already tomorrow in UTC.
                    goTo(formatDateTZ(new Date(), 'yyyy-MM-dd'));
                }}
            >
                Today
            </Button>
            <Button
                variant="outline"
                aria-label="Next week"
                onClick={() => {
                    goTo(shiftRange(range.start, 1));
                }}
            >
                <ChevronRight className="size-4" />
            </Button>
            <span className="text-sm text-[hsl(var(--v2-fg-muted))]">
                {formatDate(range.start, 'MMM d')} to{' '}
                {formatDate(range.end, range.end.startsWith(String(now.getFullYear())) ? 'MMM d' : 'MMM d, yyyy')}
            </span>
        </div>
    );
}

function EventRow({ event }: { event: Event }): ReactElement {
    const { tone, label: statusLabel, dot: dotColor } = appointmentStatus(event.status, event.start);
    return (
        <Link
            href={`/dashboard/v2/appointments/${String(event.id)}`}
            className="group grid grid-cols-[auto_1fr_auto] items-center gap-x-3 gap-y-0.5 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3 text-sm transition-colors hover:border-[hsl(var(--v2-border-strong))] hover:bg-[hsl(var(--v2-surface-1))] sm:flex"
        >
            <span className={`size-2 shrink-0 rounded-full ${dotColor}`} />
            <span className="whitespace-nowrap text-[hsl(var(--v2-fg-muted))] tabular-nums sm:w-24 sm:shrink-0">
                {event.start ? `${formatDateTZ(event.start, 'h:mm a')} CT` : 'No time'}
            </span>
            <Badge tone={tone} className="justify-self-end sm:order-last">
                {statusLabel}
            </Badge>
            <span className="col-span-3 min-w-0 truncate font-medium group-hover:text-[hsl(var(--v2-fg))] sm:flex-1">
                {event.title}
            </span>
            <span className="col-span-3 min-w-0 truncate text-[hsl(var(--v2-fg-muted))] sm:max-w-[40%] sm:shrink-0">
                {[event.contractor, event.customer].filter(Boolean).join(' · ')}
            </span>
        </Link>
    );
}

function DayCard({ day, items, today }: { day: string; items: Event[]; today: boolean }): ReactElement {
    return (
        <Card
            className={
                today ? 'ring-2 ring-[hsl(var(--v2-fg))] ring-offset-2 ring-offset-[hsl(var(--v2-surface-1))]' : ''
            }
        >
            <CardHeader>
                <div className="flex items-center gap-2">
                    <CardTitle>{day}</CardTitle>
                    {today ? <Badge tone="primary">Today</Badge> : null}
                </div>
                <CardDescription>
                    {items.length} event{items.length !== 1 ? 's' : ''}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-2">
                {items.map((e) => (
                    <EventRow key={e.id} event={e} />
                ))}
            </CardContent>
        </Card>
    );
}

export default function CalendarIndex({ events, range }: Props): ReactElement {
    const [now] = useState(() => new Date());
    const todayLabel = formatDateTZ(now, DAY);
    const grouped = events.reduce<Record<string, Event[]>>((acc, ev) => {
        const day = ev.start ? formatDateTZ(ev.start, DAY) : 'Not scheduled yet';
        (acc[day] ??= []).push(ev);
        return acc;
    }, {});

    return (
        <>
            <Head title="Calendar" />
            <Shell breadcrumbs={[{ label: 'Calendar' }]} title="Calendar" actions={<WeekNav range={range} now={now} />}>
                {Object.keys(grouped).length === 0 ? (
                    <Card className="p-8 text-center">
                        <CalendarCheck className="mx-auto mb-2 size-8 text-[hsl(var(--v2-fg-muted))]" />
                        <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No events in this range.</p>
                    </Card>
                ) : (
                    <div className="space-y-4">
                        {Object.entries(grouped).map(([day, items]) => (
                            <DayCard key={day} day={day} items={items} today={day === todayLabel} />
                        ))}
                    </div>
                )}
            </Shell>
        </>
    );
}
