import type { ReactElement } from 'react';
import { Trash2 } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { format12Hour } from '@/lib/formatters';
import { formatDate } from '@/admin/lib/formatters';
import { DAY_LABEL, type AvailabilityRecord, type Slot } from './availability';

/** "Mon, Tue, Wed" for a record's work days, in week order. */
function workDaysLine(days: number[]): string {
    return [...days]
        .sort()
        .map((d) => DAY_LABEL[d] ?? String(d))
        .join(', ');
}

/** "Mon 8:00 AM to 5:00 PM", or the hours alone when they hold every day. */
function slotLine(s: Slot): string {
    const day = s.day === undefined || s.day === null ? '' : `${DAY_LABEL[s.day] ?? String(s.day)} `;
    return `${day}${format12Hour(s.start)} to ${format12Hour(s.end)}`;
}

function Fact({ label, children }: { label: string; children: ReactElement | string }): ReactElement {
    return (
        <>
            <dt className="text-[hsl(var(--v2-fg-muted))]">{label}</dt>
            <dd className="text-[hsl(var(--v2-fg))]">{children}</dd>
        </>
    );
}

/** The regular week's days, the hours, and the days off, each only when the record has them. */
function Facts({ record: r }: { record: AvailabilityRecord }): ReactElement {
    const slots = r.slots ?? [];
    const daysOff = r.vacation_days ?? [];
    const workDays = r.date ? [] : (r.work_days ?? []);
    return (
        <dl className="grid grid-cols-[6rem_1fr] gap-x-3 gap-y-1.5 text-sm">
            {workDays.length > 0 ? <Fact label="Work days">{workDaysLine(workDays)}</Fact> : null}
            {slots.length > 0 ? (
                <Fact label="Hours">
                    <div className="space-y-0.5 tabular-nums">
                        {slots.map((s) => (
                            <p key={`${String(s.day ?? 'all')}-${s.start}-${s.end}`}>{slotLine(s)}</p>
                        ))}
                    </div>
                </Fact>
            ) : null}
            {daysOff.length > 0 ? (
                <Fact label="Days off">{daysOff.map((v) => formatDate(v, 'MMM d')).join(', ')}</Fact>
            ) : null}
        </dl>
    );
}

export function RecordCard({
    record: r,
    onRemove,
}: {
    record: AvailabilityRecord;
    onRemove: () => void;
}): ReactElement {
    return (
        <Card>
            <CardHeader>
                <div className="flex items-center gap-2">
                    <CardTitle>{r.date ? formatDate(r.date, 'EEEE, MMMM d, yyyy') : 'Regular week'}</CardTitle>
                    <Badge tone={r.is_active ? 'success' : 'neutral'}>{r.is_active ? 'Active' : 'Off'}</Badge>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        onClick={onRemove}
                        aria-label={r.date ? `Remove ${formatDate(r.date, 'EEEE, MMMM d')}` : 'Remove regular week'}
                        className="ml-auto"
                    >
                        <Trash2 className="size-3.5" />
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <Facts record={r} />
            </CardContent>
        </Card>
    );
}
