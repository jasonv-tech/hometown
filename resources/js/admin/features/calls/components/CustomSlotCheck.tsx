import type { ReactElement } from 'react';
import * as React from 'react';
import { AlertCircle, CalendarSearch, Check, Pencil, ShieldCheck } from 'lucide-react';
import { useMutation } from '@tanstack/react-query';
import axios from 'axios';
import { toast } from 'sonner';
import { format, parseISO } from 'date-fns';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { format12Hour } from '@/lib/formatters';
import { callsApi } from '@/admin/features/calls/api';
import { useCallStore } from '@/admin/features/calls/store';

function nextBusinessDayIso(leadDays: number): string {
    let remaining = leadDays;
    const out = new Date();
    while (remaining > 0) {
        out.setDate(out.getDate() + 1);
        const day = out.getDay();
        if (day !== 0 && day !== 6) remaining -= 1;
    }
    // A weekend moves to Monday.
    while (out.getDay() === 0 || out.getDay() === 6) {
        out.setDate(out.getDate() + 1);
    }
    return format(out, 'yyyy-MM-dd');
}

interface Checked {
    status: 'available' | 'unavailable';
    iso: string;
    label: string;
}

/** Asks the server whether the top pro is free at the picked time; a free time becomes the booking slot. */
function useSlotCheck(onChecked: (checked: Checked) => void) {
    const quote = useCallStore((s) => s.quote);
    const setSlot = useCallStore((s) => s.setSlot);
    const setContractor = useCallStore((s) => s.setContractor);
    const top = quote?.suggestions[0];
    const duration = quote?.slots[0]?.duration_minutes ?? 60;

    return useMutation({
        mutationFn: async (start: string) => {
            if (!top) throw new Error('No contractor yet');
            const res = await callsApi.validateSlot({ listing_id: top.listing_id, start, duration_minutes: duration });
            return { valid: res.valid, start };
        },
        onSuccess: ({ valid, start }) => {
            if (!top) return;
            const parsed = parseISO(start);
            const iso = parsed.toISOString();
            const label = format(parsed, 'EEE MMM d, h:mm a');
            if (valid) {
                const end = new Date(parsed.getTime() + duration * 60 * 1000).toISOString();
                setSlot({
                    start: iso,
                    end,
                    company_id: top.company_id,
                    listing_id: top.listing_id,
                    duration_minutes: duration,
                });
                setContractor(top.company_id);
            }
            onChecked({ status: valid ? 'available' : 'unavailable', iso, label });
        },
        onError: (err: unknown) => {
            const status = axios.isAxiosError(err) ? err.response?.status : undefined;
            toast.error(status === 422 ? 'Pick a time that hasn’t passed.' : 'We couldn’t check that time. Try again.');
        },
    });
}

function ConfirmedTime({ label, onEdit }: { label: string; onEdit: () => void }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-success))] bg-[hsl(var(--v2-success-soft))] p-3">
            <div className="flex items-start gap-3">
                <ShieldCheck className="mt-0.5 size-5 shrink-0 text-[hsl(var(--v2-success-fg))]" />
                <div className="flex-1">
                    <p className="text-xs font-semibold tracking-wide text-[hsl(var(--v2-success-fg))] uppercase">
                        Custom time confirmed
                    </p>
                    <p className="mt-0.5 text-sm font-medium text-[hsl(var(--v2-fg))]">{label}</p>
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        Selected as the booking slot and ready to book.
                    </p>
                </div>
                <Button variant="ghost" size="sm" onClick={onEdit}>
                    <Pencil className="size-3.5" /> Edit
                </Button>
            </div>
        </div>
    );
}

function TakenTime({ label }: { label: string }): ReactElement {
    return (
        <div className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-destructive))] bg-[hsl(var(--v2-destructive-soft))] p-3">
            <AlertCircle className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-destructive-fg))]" />
            <div className="flex-1 text-xs">
                <p className="font-semibold text-[hsl(var(--v2-destructive-fg))]">{label} is booked</p>
                <p className="text-[hsl(var(--v2-fg-muted))]">
                    That time conflicts with another appointment. Try a different slot.
                </p>
            </div>
        </div>
    );
}

interface PickerProps {
    leadDays: number;
    date: string;
    time: string;
    onDate: (date: string) => void;
    onTime: (time: string) => void;
    checking: boolean;
    onCheck: () => void;
}

function TimePicker({ leadDays, date, time, onDate, onTime, checking, onCheck }: PickerProps): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border border-dashed border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] p-3">
            <div className="mb-2 flex items-center gap-2 text-xs font-medium text-[hsl(var(--v2-fg))]">
                <CalendarSearch className="size-4 text-[hsl(var(--v2-fg))]" />
                Customer wants a different time?
            </div>
            <p className="mb-2 text-xs text-[hsl(var(--v2-fg-muted))]">
                Pick a date at least {leadDays} business day{leadDays === 1 ? '' : 's'} out, then check availability
                before reading it back.
            </p>
            <div className="grid grid-cols-[1fr_1fr_auto] gap-2">
                <div>
                    <Label htmlFor="custom-date" className="text-[10px] tracking-wide uppercase">
                        Date
                    </Label>
                    <Input
                        id="custom-date"
                        type="date"
                        value={date}
                        min={nextBusinessDayIso(leadDays)}
                        onChange={(e) => {
                            onDate(e.target.value);
                        }}
                    />
                </div>
                <div>
                    <Label htmlFor="custom-time" className="text-[10px] tracking-wide uppercase">
                        Time
                    </Label>
                    <Input
                        id="custom-time"
                        type="time"
                        lang="en-US"
                        value={time}
                        onChange={(e) => {
                            onTime(e.target.value);
                        }}
                        step={900}
                    />
                    {time ? (
                        <p className="mt-1 text-[11px] text-[hsl(var(--v2-fg-muted))] tabular-nums">
                            {format12Hour(time)}
                        </p>
                    ) : null}
                </div>
                <div className="flex items-end">
                    <Button variant="secondary" onClick={onCheck} loading={checking} disabled={!date || !time}>
                        <Check className="size-4" /> Check
                    </Button>
                </div>
            </div>
        </div>
    );
}

export function CustomSlotCheck({ leadDays }: { leadDays: number }): ReactElement | null {
    const hasTop = useCallStore((s) => (s.quote?.suggestions.length ?? 0) > 0);
    const selectedStart = useCallStore((s) => s.selectedSlot?.start);
    const setSlot = useCallStore((s) => s.setSlot);
    const [date, setDate] = React.useState(() => nextBusinessDayIso(leadDays));
    const [time, setTime] = React.useState('09:00');
    const [checked, setChecked] = React.useState<Checked | null>(null);
    const check = useSlotCheck(setChecked);

    if (!hasTop) return null;

    // A confirmed time shows as a card the rep must Edit to change, so it is not overwritten by accident. Once the rep
    // picks a top-list slot instead, the card drops: the store's slot is the one source of truth for what's booked.
    if (checked?.status === 'available' && selectedStart === checked.iso) {
        return (
            <ConfirmedTime
                label={checked.label}
                onEdit={() => {
                    setChecked(null);
                    setSlot(null);
                }}
            />
        );
    }
    // A new date or time clears the note that the last one was taken.
    const edit = (apply: () => void): void => {
        apply();
        if (checked?.status === 'unavailable') setChecked(null);
    };
    return (
        <div className="space-y-2">
            {checked?.status === 'unavailable' ? <TakenTime label={checked.label} /> : null}
            <TimePicker
                leadDays={leadDays}
                date={date}
                time={time}
                onDate={(d) => {
                    edit(() => {
                        setDate(d);
                    });
                }}
                onTime={(t) => {
                    edit(() => {
                        setTime(t);
                    });
                }}
                checking={check.isPending}
                onCheck={() => {
                    check.mutate(`${date}T${time}:00`);
                }}
            />
        </div>
    );
}
