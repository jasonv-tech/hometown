import { api } from '@/lib/api';
import { csrfToken } from '@/lib/csrf';
import { readJson } from '@/lib/json';
import type { MessageDTO } from './types';

/** Sends a message with its photos; the saved message, or null when it did not go through. */
export async function sendAppointmentMessage(
    appointmentId: number,
    text: string,
    images: File[],
): Promise<MessageDTO | null> {
    const form = new FormData();
    form.append('message', text);
    images.forEach((f, i) => {
        form.append(`images[${String(i)}]`, f);
    });
    const res = await fetch(`/portal/client/appointments/${String(appointmentId)}/send`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken() },
        body: form,
    });
    if (!res.ok) return null;
    const data = await readJson<{ success?: boolean; message?: MessageDTO }>(res);
    return data.success && data.message ? data.message : null;
}

export async function cancelAppointment(appointmentId: number): Promise<boolean> {
    const res = await api.post(`/portal/client/appointments/${String(appointmentId)}/cancel`);
    return res.success;
}

export type RatingResult = { ok: true; keptEarlier: boolean } | { ok: false; message: string | undefined };

export async function rateAppointment(appointmentId: number, stars: number, comment: string): Promise<RatingResult> {
    const res = await api.post(`/portal/client/appointments/${String(appointmentId)}/rate`, {
        stars,
        comment: comment || undefined,
    });
    if (!res.success) return { ok: false, message: res.message };
    const kept = (res.data as { public_review?: string } | undefined)?.public_review === 'kept';
    return { ok: true, keptEarlier: kept };
}
