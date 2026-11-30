import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';
import type { CustomerData, ScheduleData, ServiceData } from './types';

interface Scheduled {
    appointment: { customer?: string | null };
    /** How the customer heard: their account, a text from the pro's line, or not at all. */
    told?: 'account' | 'text' | null;
    redirect?: string;
}

const orNull = (text: string): string | null => text || null;

/** The job as the server takes it: the wall clock the pro typed, sent as typed (docs/internal/audit/ContractorQuickSchedule.tsx.md). */
function payloadOf(customer: CustomerData, service: ServiceData, schedule: ScheduleData): Record<string, unknown> {
    // The price the pro set, or the one Homie suggested, with Homie's range.
    const range = service.pricingMode === 'ai' ? service.aiEstimate : null;
    return {
        customer_id: customer.existingId,
        customer_name: orNull(customer.name),
        customer_email: orNull(customer.email),
        customer_phone: orNull(customer.phone),
        service_type: service.type,
        description: orNull(service.description),
        scheduled_at: schedule.date && schedule.time ? `${schedule.date} ${schedule.time}` : null,
        duration_minutes: Number(schedule.duration) || 60,
        notes: orNull(schedule.notes),
        price: service.price ? Number(service.price) : null,
        price_min: range?.min ?? null,
        price_max: range?.max ?? null,
    };
}

/** Says how the customer heard, or that nobody told them. */
function doneText({ appointment, told }: Scheduled): string {
    const who = appointment.customer ?? 'The customer';
    if (told === 'account') return `Job scheduled. ${who} was sent the details.`;
    if (told === 'text') return `Job scheduled. ${who} was texted from your line.`;
    return `Job scheduled. Let ${who === 'The customer' ? 'the customer' : who} know the time.`;
}

export type ScheduleResult = { ok: true; message: string; redirect: string } | { ok: false; message: string };

export async function scheduleJob(
    customer: CustomerData,
    service: ServiceData,
    schedule: ScheduleData,
): Promise<ScheduleResult> {
    try {
        const res = await fetch('/portal/contractor/api/quick-schedule', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify(payloadOf(customer, service, schedule)),
        });
        if (!res.ok) {
            const err = await readJsonOrNull<{ error?: string }>(res);
            return { ok: false, message: err?.error ?? 'We couldn’t schedule the job. Try again.' };
        }
        const data = await readJson<Scheduled>(res);
        return { ok: true, message: doneText(data), redirect: data.redirect ?? '/portal/contractor/projects' };
    } catch {
        return { ok: false, message: 'We couldn’t reach the server. Check your connection and try again.' };
    }
}
