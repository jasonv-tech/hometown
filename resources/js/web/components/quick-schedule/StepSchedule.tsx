import type { ReactElement } from 'react';
import { Clock } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { format12Hour } from '@/lib/formatters';

/*  Types                                                              */

import type { ScheduleData } from '@/web/components/quick-schedule/types';

export const DURATION_OPTIONS = [
    { label: '30 min', value: '30' },
    { label: '1 hour', value: '60' },
    { label: '2 hours', value: '120' },
    { label: '4 hours', value: '240' },
    { label: 'Full day', value: '480' },
] as const;

export function StepSchedule({
    data,
    onChange,
}: {
    data: ScheduleData;
    onChange: (d: ScheduleData) => void;
}): ReactElement {
    return (
        <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <Label htmlFor="sched-date">Date *</Label>
                    <Input
                        id="sched-date"
                        type="date"
                        value={data.date}
                        className="mt-1.5"
                        onChange={(e) => {
                            onChange({ ...data, date: e.target.value });
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="sched-time">Time *</Label>
                    <Input
                        id="sched-time"
                        type="time"
                        value={data.time}
                        lang="en-US"
                        className="mt-1.5"
                        onChange={(e) => {
                            onChange({ ...data, time: e.target.value });
                        }}
                    />
                    {data.time && (
                        <p className="mt-1 text-[11px] text-muted-foreground tabular-nums">{format12Hour(data.time)}</p>
                    )}
                </div>
            </div>

            <div>
                <Label>Duration</Label>
                <div className="mt-1.5 flex flex-wrap gap-2">
                    {DURATION_OPTIONS.map((opt) => (
                        <button
                            key={opt.value}
                            onClick={() => {
                                onChange({ ...data, duration: opt.value });
                            }}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-lg border px-4 py-2 text-sm font-medium transition-all',
                                data.duration === opt.value
                                    ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                                    : 'border-border bg-muted/50 hover:bg-muted',
                            )}
                        >
                            <Clock className="h-3.5 w-3.5" />
                            {opt.label}
                        </button>
                    ))}
                </div>
            </div>

            <div>
                <Label htmlFor="sched-notes">Notes (optional)</Label>
                <Textarea
                    id="sched-notes"
                    placeholder="Gate code, parking instructions, special requests…"
                    value={data.notes}
                    rows={3}
                    className="mt-1.5"
                    onChange={(e) => {
                        onChange({ ...data, notes: e.target.value });
                    }}
                />
            </div>
        </div>
    );
}

/*  Step 4: Review                                                     */
