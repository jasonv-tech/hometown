import type { ReactElement } from 'react';
import { Clock, Plus, Trash2 } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { format12Hour } from '@/lib/formatters';
import { fadeIn, listItem, listStagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import { Time12Input } from '@/web/components/ui/Time12Input';
import { DAYS, type KeyedSlot } from './calendarData';
import type { AvailabilityForm } from './useAvailability';

function weekOf(days: number): { status: string; label: string } {
    if (days >= 5) return { status: 'active', label: 'Full time' };
    return days >= 3 ? { status: 'pending', label: 'Part time' } : { status: 'low', label: 'Limited' };
}

function WorkDaysCard({ form }: { form: AvailabilityForm }): ReactElement {
    const activeDayCount = form.workDays.length;
    const week = weekOf(activeDayCount);
    return (
        <Card className="shadow-sm">
            <CardHeader>
                <div className="flex items-center justify-between">
                    <div>
                        <CardTitle className="text-base font-semibold">Working days</CardTitle>
                        <CardDescription>
                            {activeDayCount} day{activeDayCount === 1 ? '' : 's'} per week
                        </CardDescription>
                    </div>
                    <StatusBadge status={week.status} label={week.label} size="sm" />
                </div>
            </CardHeader>
            <CardContent>
                <div className="flex flex-wrap gap-2">
                    {DAYS.map((d, i) => (
                        <button
                            type="button"
                            key={d}
                            onClick={() => {
                                form.toggleDay(i);
                            }}
                            className={cn(
                                'min-w-[64px] flex-1 rounded-lg border px-3 py-2.5 text-sm font-medium shadow-sm transition-all sm:flex-none sm:px-4',
                                form.workDays.includes(i)
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-card text-muted-foreground hover:border-foreground/25 hover:bg-muted/50 hover:text-foreground',
                            )}
                            aria-pressed={form.workDays.includes(i)}
                        >
                            {d}
                        </button>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}

function SlotRow({
    form,
    s,
    index,
    only,
}: {
    form: AvailabilityForm;
    s: KeyedSlot;
    index: number;
    only: boolean;
}): ReactElement {
    return (
        <motion.div
            key={s.key}
            variants={listItem}
            className={cn(
                'flex flex-col gap-3 rounded-lg border border-border bg-card px-4 py-3 shadow-sm transition-colors hover:border-foreground/25 hover:bg-muted/30 sm:flex-row sm:items-center sm:px-6 sm:py-4',
            )}
        >
            <div className="flex items-center gap-2 text-xs font-medium tracking-wider text-muted-foreground uppercase sm:hidden">
                <Clock className="h-3.5 w-3.5" />
                Slot {index + 1}
            </div>
            <div className="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div className="flex flex-1 flex-col gap-1 sm:flex-none">
                    <span className="text-xs font-medium text-muted-foreground sm:sr-only" aria-hidden>
                        Start
                    </span>
                    <Time12Input
                        value={s.start}
                        label={`Slot ${String(index + 1)} start`}
                        onChange={(v) => {
                            form.updateSlot(s.key, 'start', v);
                        }}
                        className="w-full sm:w-32"
                    />
                </div>
                <span className="hidden text-muted-foreground sm:inline">—</span>
                <div className="flex flex-1 flex-col gap-1 sm:flex-none">
                    <span className="text-xs font-medium text-muted-foreground sm:sr-only" aria-hidden>
                        End
                    </span>
                    <Time12Input
                        value={s.end}
                        label={`Slot ${String(index + 1)} end`}
                        onChange={(v) => {
                            form.updateSlot(s.key, 'end', v);
                        }}
                        className="w-full sm:w-32"
                    />
                </div>
                <span className="hidden text-[11px] text-muted-foreground tabular-nums sm:inline">
                    ({format12Hour(s.start)} to {format12Hour(s.end)})
                </span>
            </div>
            <Button
                variant="ghost"
                size="icon-sm"
                onClick={() => {
                    form.removeSlot(s.key);
                }}
                disabled={only}
                aria-label="Remove slot"
                className="self-end sm:self-center"
            >
                <Trash2 className="h-4 w-4" />
            </Button>
        </motion.div>
    );
}

function SlotsCard({ form }: { form: AvailabilityForm }): ReactElement {
    const slots = form.slots;
    return (
        <Card className="shadow-sm">
            <CardHeader className="flex flex-row items-center justify-between space-y-0">
                <div>
                    <CardTitle className="text-base font-semibold">Time slots</CardTitle>
                    <CardDescription>When you're open for new work</CardDescription>
                </div>
                <Button variant="outline" size="sm" onClick={form.addSlot}>
                    <Plus className="h-4 w-4" />
                    <span className="hidden sm:inline">Add slot</span>
                </Button>
            </CardHeader>
            <CardContent>
                <motion.div variants={listStagger} initial="hidden" animate="visible" className="space-y-3">
                    {slots.map((s, i) => (
                        <SlotRow key={s.key} form={form} s={s} index={i} only={slots.length === 1} />
                    ))}
                </motion.div>
            </CardContent>
        </Card>
    );
}

export function AvailabilityTab({ form }: { form: AvailabilityForm }): ReactElement {
    return (
        <>
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                <WorkDaysCard form={form} />
            </motion.div>
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                <SlotsCard form={form} />
            </motion.div>
            <div className="flex justify-end">
                <Button loading={form.saving} onClick={() => void form.save()} className="w-full sm:w-auto">
                    Save availability
                </Button>
            </div>
        </>
    );
}
