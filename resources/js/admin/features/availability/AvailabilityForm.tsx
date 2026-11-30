import type { FormEvent, ReactElement } from 'react';
import * as React from 'react';
import { useForm } from '@inertiajs/react';
import { Plus, Trash2, X } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/admin/ui/button';
import { Checkbox } from '@/admin/ui/checkbox';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { format12Hour } from '@/lib/formatters';
import { formatDate } from '@/admin/lib/formatters';
import { DAY_LABEL, DAY_NAME, DAY_VALUES, type FormState, type Slot } from './availability';

type SetData = <K extends keyof FormState>(key: K, value: FormState[K]) => void;

interface FieldProps {
    data: FormState;
    setData: SetData;
}

function WorkDays({ data, setData }: FieldProps): ReactElement {
    const toggleDay = (d: number): void => {
        const has = data.work_days.includes(d);
        setData('work_days', has ? data.work_days.filter((x) => x !== d) : [...data.work_days, d].sort());
    };
    return (
        <fieldset>
            <legend className="text-sm font-medium text-[hsl(var(--v2-fg))]">Work days</legend>
            <div className="mt-1.5 flex flex-wrap gap-1.5">
                {DAY_VALUES.map((d) => {
                    const on = data.work_days.includes(d);
                    return (
                        <button
                            type="button"
                            key={d}
                            onClick={() => {
                                toggleDay(d);
                            }}
                            aria-pressed={on}
                            aria-label={DAY_NAME[d]}
                            className={
                                'h-8 min-w-11 rounded-[var(--v2-radius-md)] px-2.5 text-xs font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] ' +
                                (on
                                    ? 'bg-[hsl(var(--v2-primary))] text-[hsl(var(--v2-fg-on-primary))]'
                                    : 'border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))]')
                            }
                        >
                            {DAY_LABEL[d]}
                        </button>
                    );
                })}
            </div>
        </fieldset>
    );
}

let slotCount = 0;
const newKey = (): string => {
    slotCount += 1;
    return `slot-${String(slotCount)}`;
};

/** The hours of the day, each row with a key that stays while its times change. */
function Hours({ data, setData }: FieldProps): ReactElement {
    const [keys, setKeys] = React.useState<string[]>(() => data.slots.map(newKey));
    const updateSlot = (i: number, patch: Partial<Slot>): void => {
        setData(
            'slots',
            data.slots.map((slot, j) => (j === i ? { ...slot, ...patch } : slot)),
        );
    };
    const removeSlot = (i: number): void => {
        setData('slots', data.slots.toSpliced(i, 1));
        setKeys((k) => k.toSpliced(i, 1));
    };
    const addSlot = (): void => {
        setData('slots', [...data.slots, { start: '13:00', end: '17:00' }]);
        setKeys((k) => [...k, newKey()]);
    };
    return (
        <fieldset>
            <legend className="text-sm font-medium text-[hsl(var(--v2-fg))]">Hours</legend>
            <div className="mt-1.5 space-y-2">
                {data.slots.map((s, i) => (
                    <div key={keys[i] ?? `slot-${s.start}-${s.end}`} className="flex items-center gap-2">
                        <Input
                            type="time"
                            lang="en-US"
                            aria-label="Starts"
                            value={s.start}
                            onChange={(e) => {
                                updateSlot(i, { start: e.target.value });
                            }}
                            className="w-32"
                        />
                        <span className="text-xs text-[hsl(var(--v2-fg-muted))]">to</span>
                        <Input
                            type="time"
                            lang="en-US"
                            aria-label="Ends"
                            value={s.end}
                            onChange={(e) => {
                                updateSlot(i, { end: e.target.value });
                            }}
                            className="w-32"
                        />
                        <Button
                            type="button"
                            size="icon-sm"
                            variant="ghost"
                            aria-label={`Remove ${format12Hour(s.start)} to ${format12Hour(s.end)}`}
                            onClick={() => {
                                removeSlot(i);
                            }}
                            disabled={data.slots.length === 1}
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    </div>
                ))}
            </div>
            <Button type="button" size="sm" variant="outline" className="mt-2" onClick={addSlot}>
                <Plus className="size-3.5" /> Add hours
            </Button>
        </fieldset>
    );
}

function DaysOff({ data, setData }: FieldProps): ReactElement {
    const [dayOff, setDayOff] = React.useState('');
    const addDayOff = (): void => {
        if (!dayOff || data.vacation_days.includes(dayOff)) return;
        setData('vacation_days', [...data.vacation_days, dayOff].sort());
        setDayOff('');
    };
    return (
        <fieldset>
            <legend className="text-sm font-medium text-[hsl(var(--v2-fg))]">Days off</legend>
            <div className="mt-1.5 flex items-center gap-2">
                <Input
                    type="date"
                    aria-label="Day off"
                    value={dayOff}
                    onChange={(e) => {
                        setDayOff(e.target.value);
                    }}
                    className="sm:max-w-56"
                />
                <Button type="button" size="sm" variant="outline" onClick={addDayOff} disabled={!dayOff}>
                    Add
                </Button>
            </div>
            {data.vacation_days.length > 0 ? (
                <ul className="mt-2 flex flex-wrap gap-1.5">
                    {data.vacation_days.map((v) => (
                        <li
                            key={v}
                            className="inline-flex h-7 items-center gap-1 rounded-full bg-[hsl(var(--v2-warning-soft))] pr-1 pl-2.5 text-xs font-medium text-[hsl(var(--v2-warning-fg))]"
                        >
                            {formatDate(v, 'EEE, MMM d')}
                            <button
                                type="button"
                                aria-label={`Remove ${formatDate(v, 'EEEE, MMMM d')}`}
                                onClick={() => {
                                    setData(
                                        'vacation_days',
                                        data.vacation_days.filter((x) => x !== v),
                                    );
                                }}
                                className="flex size-5 items-center justify-center rounded-full outline-none hover:bg-[hsl(var(--v2-warning-fg)/.12)] focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)]"
                            >
                                <X className="size-3" />
                            </button>
                        </li>
                    ))}
                </ul>
            ) : null}
        </fieldset>
    );
}

/** Their regular week, or one date that is different. */
export function AvailabilityForm({ companyId }: { companyId: number }): ReactElement {
    const { data, setData, processing, post, reset, errors } = useForm<FormState>({
        company_id: companyId,
        date: '',
        is_active: true,
        work_days: [1, 2, 3, 4, 5],
        vacation_days: [],
        slots: [{ start: '08:00', end: '17:00' }],
    });
    const submit = (e: FormEvent): void => {
        e.preventDefault();
        post('/dashboard/v2/availability', {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Availability saved');
                reset('date', 'vacation_days');
            },
            onError: () => {
                toast.error('We couldn’t save the hours. Check the dates and times, then try again.');
            },
        });
    };
    return (
        <form onSubmit={submit} className="space-y-5">
            <div>
                <Label htmlFor="date">One date only</Label>
                <Input
                    id="date"
                    type="date"
                    value={data.date}
                    onChange={(e) => {
                        setData('date', e.target.value);
                    }}
                    className="mt-1.5 sm:max-w-56"
                />
                <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">Leave it empty to set their regular week.</p>
                {errors.date ? (
                    <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">{errors.date}</p>
                ) : null}
            </div>
            <WorkDays data={data} setData={setData} />
            <Hours data={data} setData={setData} />
            <DaysOff data={data} setData={setData} />
            <div className="flex w-fit items-center gap-2">
                <Checkbox
                    id="availability-active"
                    checked={data.is_active}
                    onChange={(e) => {
                        setData('is_active', e.target.checked);
                    }}
                />
                <Label htmlFor="availability-active" className="cursor-pointer text-sm font-normal">
                    Active
                </Label>
            </div>
            <Button type="submit" loading={processing}>
                Save availability
            </Button>
        </form>
    );
}
