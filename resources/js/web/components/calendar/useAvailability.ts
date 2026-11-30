import { useState } from 'react';
import { toast } from 'sonner';
import { csrfToken } from '@/lib/csrf';
import { fromIsoDays, keyed, toIsoDays, type Availability, type KeyedSlot } from './calendarData';

const NEW_SLOT = { start: '09:00', end: '17:00' };

export interface AvailabilityForm {
    workDays: number[];
    slots: KeyedSlot[];
    saving: boolean;
    toggleDay: (day: number) => void;
    updateSlot: (key: string, field: 'start' | 'end', value: string) => void;
    addSlot: () => void;
    removeSlot: (key: string) => void;
    save: () => Promise<void>;
}

/** The week the pro works and its hours, edited here and saved together. */
export function useAvailability(availability: Availability): AvailabilityForm {
    const [workDays, setWorkDays] = useState<number[]>(() =>
        fromIsoDays(availability.global.work_days ?? [1, 2, 3, 4, 5]),
    );
    const [slots, setSlots] = useState<KeyedSlot[]>(() => (availability.global.slots ?? [NEW_SLOT]).map(keyed));
    const [saving, setSaving] = useState(false);

    const save = async (): Promise<void> => {
        setSaving(true);
        try {
            const res = await fetch('/portal/contractor/calendar/global', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    work_days: toIsoDays(workDays),
                    slots: slots.map(({ start, end }) => ({ start, end })),
                }),
            });
            if (res.ok) toast.success('Availability saved');
            else toast.error('We couldn’t save your availability. Try again.');
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };

    return {
        workDays,
        slots,
        saving,
        toggleDay: (day) => {
            setWorkDays((prev) => (prev.includes(day) ? prev.filter((d) => d !== day) : [...prev, day].sort()));
        },
        updateSlot: (key, field, value) => {
            setSlots((prev) => prev.map((s) => (s.key === key ? { ...s, [field]: value } : s)));
        },
        addSlot: () => {
            setSlots((prev) => [...prev, keyed(NEW_SLOT)]);
        },
        removeSlot: (key) => {
            setSlots((prev) => prev.filter((s) => s.key !== key));
        },
        save,
    };
}
