import { formatAppointmentTime, formatPhone } from '@/lib/formatters';
import { readJsonOrNull } from '@/lib/json';

export interface Thread {
    id: number;
    /** "sms": someone who texted the pro's line; "portal": a customer who booked online. */
    channel?: 'sms' | 'portal';
    /** Homie answers this text conversation for the pro right now. */
    ai_answering?: boolean;
    /** The pro has Workforce, so Homie can answer their texts. */
    homie_available?: boolean;
    /** The customer replied STOP (or Cancel, Quit…) and can't be texted. */
    texts_off?: boolean;
    /** The customer wrote something the pro hasn't opened yet. */
    unread?: boolean;
    client?: {
        id: number | null;
        first_name?: string | null;
        last_name?: string | null;
        email?: string | null;
        phone?: string | null;
        profile_picture?: string | null;
    } | null;
    appointment?: {
        id: number;
        title?: string | null;
        scheduled_at?: string | null;
        status?: string;
        coming_up?: boolean;
    } | null;
    last_message?: { content?: string; created_at?: string | null } | null;
}

export interface Message {
    id: number | string;
    content: string;
    user_id: number | null;
    /** The business (the pro, or Homie for them) or the customer. */
    side?: 'business' | 'customer';
    author?: string | null;
    /** A STOP or START the customer texted: the carrier's words, shown as what they did. */
    keyword?: 'opt_out' | 'opt_in' | null;
    created_at: string;
}

/** Their name, or their number; with neither, `fallback`: "Customer" as a label, "the customer" in a sentence. */
export function clientName(t: Thread | null, fallback = 'Customer'): string {
    const client: Partial<NonNullable<Thread['client']>> = t?.client ?? {};
    const name = [client.first_name, client.last_name].filter(Boolean).join(' ').trim();
    if (name) return name;
    return client.phone ? formatPhone(client.phone) : fallback;
}

/** Today's messages by the hour, older ones by the day. */
export function when(iso?: string | null): string {
    if (!iso) return '';
    const date = new Date(iso);
    if (isNaN(date.getTime())) return '';
    return date.toDateString() === new Date().toDateString()
        ? date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })
        : date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

export function clockOf(iso: string): string {
    return new Date(iso).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}

export function jobLine(t: Thread): string {
    if (!t.appointment) return t.channel === 'sms' ? 'Texted your line' : 'No job yet';
    const title = t.appointment.title ?? 'Job';
    return t.appointment.scheduled_at
        ? `${title} · ${formatAppointmentTime(t.appointment.scheduled_at, { month: 'short', day: 'numeric' })}`
        : title;
}

/** The server's own sentence when it sends one, so the pro reads why. */
export async function reason(res: Response, fallback: string): Promise<string> {
    const body = await readJsonOrNull<{ message?: unknown }>(res);
    return typeof body?.message === 'string' && body.message ? body.message : fallback;
}

export function textsOff(t: Thread): boolean {
    return t.channel === 'sms' && Boolean(t.texts_off);
}

export function matches(t: Thread, q: string): boolean {
    return `${clientName(t)} ${t.client?.email ?? ''} ${t.client?.phone ?? ''} ${t.appointment?.title ?? ''}`
        .toLowerCase()
        .includes(q);
}
