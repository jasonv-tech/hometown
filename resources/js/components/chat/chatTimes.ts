import { formatAppointmentTime } from '@/lib/formatters';

function sameDay(a: Date, b: Date): boolean {
    return a.toDateString() === b.toDateString();
}

function shiftedDays(days: number): Date {
    const day = new Date();
    day.setDate(day.getDate() + days);
    return day;
}

/** When the last message came: the time today, "Yesterday", or the date. */
export function lastMessageTime(dateString: string | null | undefined): string {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (sameDay(date, new Date())) return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
    if (sameDay(date, shiftedDays(-1))) return 'Yesterday';
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/** The day of a visit: "Today", "Tomorrow", or a short date in the job's own zone. */
export function visitDay(dateString: string): string {
    const date = new Date(dateString);
    if (sameDay(date, new Date())) return 'Today';
    if (sameDay(date, shiftedDays(1))) return 'Tomorrow';
    return formatAppointmentTime(dateString, { weekday: 'short', month: 'short', day: 'numeric' });
}

export function visitTime(dateString: string): string {
    return formatAppointmentTime(dateString, { hour: 'numeric', minute: '2-digit' });
}
