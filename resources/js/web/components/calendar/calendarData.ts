import { formatAppointmentTime } from '@/lib/formatters';
import { businessDay } from '@/components/dashboard/utils';

export interface Slot {
    start: string;
    end: string;
}

/** A slot as the form edits it, with a key that stays while its times change. */
export interface KeyedSlot extends Slot {
    key: string;
}

let slotCount = 0;

export function keyed(slot: Slot): KeyedSlot {
    slotCount += 1;
    return { ...slot, key: `slot-${String(slotCount)}` };
}

export interface Availability {
    global: {
        work_days?: number[];
        slots?: Slot[];
    };
    dates?: { id: number; date: string; is_active: boolean }[];
}

/** A day the pro marked as open or closed by hand. */
export interface MarkedDay {
    id: string;
    date: string;
    isActive: boolean;
}

export interface Job {
    id: number;
    title: string | null;
    customer: string | null;
    scheduled_at: string | null;
    status: string;
    past_due: boolean;
    /** They replied STOP to the pro's line: call them about it. */
    texts_off?: boolean;
}

/** A day off, in both themes: thin diagonal lines, where a fill was a shade away from the card in dark. */
export const DAY_OFF =
    'bg-[repeating-linear-gradient(135deg,color-mix(in_srgb,var(--muted-foreground)_28%,transparent)_0_1px,transparent_1px_7px)]';

export const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
export const DAYS_FULL = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
export const DAYS_SHORT = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
export const MONTH_NAMES = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

export const jobTime = (iso: string): string => formatAppointmentTime(iso, { hour: 'numeric', minute: '2-digit' });

/** The server counts days as ISO does, Monday 1 to Sunday 7; this page as Date.getDay() does, Sunday 0. */
export const fromIsoDays = (days: number[]): number[] => days.map((d) => d % 7);
export const toIsoDays = (days: number[]): number[] => days.map((d) => (d === 0 ? 7 : d)).sort((a, b) => a - b);

export function toDateKey(date: Date): string {
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${String(date.getFullYear())}-${m}-${d}`;
}

export function isSameDay(a: Date, b: Date): boolean {
    return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

/** `?date=YYYY-MM-DD`, so the dashboard's per-day links open the calendar on that day and month. */
export function dateFromUrl(): Date | null {
    const param = new URLSearchParams(window.location.search).get('date');
    const m = param ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(param) : null;
    if (!m) return null;
    const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    return Number.isNaN(d.getTime()) ? null : d;
}

/** Six weeks of days, from the Sunday on or before the first of the month. */
export function monthCells(viewDate: Date): Date[] {
    const year = viewDate.getFullYear();
    const month = viewDate.getMonth();
    const startDayOfWeek = new Date(year, month, 1).getDay();
    return [...Array(42).keys()].map((i) => new Date(year, month, 1 - startDayOfWeek + i));
}

function groupBy<T>(items: T[], keyOf: (item: T) => string | null): Map<string, T[]> {
    const map = new Map<string, T[]>();
    for (const item of items) {
        const key = keyOf(item);
        if (key === null) continue;
        map.set(key, [...(map.get(key) ?? []), item]);
    }
    return map;
}

export function markedDaysOf(availability: Availability): Map<string, MarkedDay[]> {
    const marked = (availability.dates ?? []).map((d) => ({ id: String(d.id), date: d.date, isActive: d.is_active }));
    return groupBy(marked, (d) => d.date.slice(0, 10));
}

/** Jobs by the calendar day they fall on where the business is. */
export const jobsByDay = (jobs: Job[]): Map<string, Job[]> =>
    groupBy(jobs, (job) => (job.scheduled_at ? businessDay(job.scheduled_at) : null));
